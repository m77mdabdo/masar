<?php

declare(strict_types=1);

namespace App\Actions\Articles;

use App\Models\Article;
use App\Models\ArticleRevision;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

/**
 * Put a story back the way a revision says it was.
 *
 * The snapshots have been written before every save since the CMS was built,
 * and nothing could read one: the comment at the write site said "so a bad edit
 * is recoverable", which was a promise the panel could not keep.
 *
 * Two rules make the restore safe rather than a second bad edit:
 *
 * - **It snapshots the current state first.** A restore is itself an edit, and
 *   an editor who restores the wrong revision must be able to undo that too.
 * - **It does not touch `status`, `published_at` or anything the workflow
 *   owns.** `status` is written only by TransitionArticleStatus, and a
 *   restore that moved an article backwards through the pipeline would be the
 *   worse outcome docs/DEFERRED.md warned about. The snapshot never held those
 *   fields, and this never writes them.
 *
 * Blocks and sources are replaced wholesale, not merged. A merge would need to
 * know which of two orderings is the one an editor meant, and it does not.
 */
final class RestoreArticleRevision
{
    public function __construct(
        private readonly CreateArticleRevision $snapshots,
        private readonly UpdateGateFailuresCount $gate,
    ) {}

    public function __invoke(ArticleRevision $revision, Article $article, User $actor): Article
    {
        Gate::forUser($actor)->authorize('update', $article);

        if ((int) $revision->article_id !== (int) $article->getKey()) {
            throw new RuntimeException('The revision belongs to another article.');
        }

        $snapshot = (array) $revision->snapshot;

        DB::transaction(function () use ($snapshot, $article, $actor, $revision): void {
            // Before anything changes: the state being replaced is itself worth
            // a revision, and it is the only way back from a wrong restore.
            $this->snapshots->__invoke(
                $article,
                $actor,
                __('قبل الاستعادة إلى نسخة :date', ['date' => $revision->created_at?->format('Y-m-d H:i') ?? '—']),
            );

            $article->forceFill([
                'title' => $snapshot['title'] ?? $article->title,
                'subtitle' => $snapshot['subtitle'] ?? null,
                'summary' => $snapshot['summary'] ?? null,
                'why_it_matters' => $snapshot['why_it_matters'] ?? null,
                'business_impact' => $snapshot['business_impact'] ?? null,
                'opportunity' => $snapshot['opportunity'] ?? null,
                'key_numbers' => $snapshot['key_numbers'] ?? null,
                'updated_content_at' => now(),
            ])->save();

            $article->blocks()->delete();

            foreach ((array) ($snapshot['blocks'] ?? []) as $index => $block) {
                $article->blocks()->create([
                    'type' => $block['type'] ?? 'paragraph',
                    'data' => $block['data'] ?? [],
                    'sort_order' => $block['sort_order'] ?? $index,
                ]);
            }

            $article->sources()->delete();

            foreach ((array) ($snapshot['sources'] ?? []) as $index => $source) {
                $article->sources()->create([
                    'title' => $source['title'] ?? '',
                    'url' => $source['url'] ?? null,
                    'publisher' => $source['publisher'] ?? null,
                    'source_type' => $source['source_type'] ?? 'official_document',
                    'accessed_at' => $source['accessed_at'] ?? null,
                    'sort_order' => $source['sort_order'] ?? $index,
                ]);
            }
        });

        $article = $article->fresh();

        // The summary and the sources are gate rules, so a restore can change
        // whether the story may publish. Every other write path recomputes it.
        $this->gate->__invoke($article);

        return $article->fresh();
    }
}
