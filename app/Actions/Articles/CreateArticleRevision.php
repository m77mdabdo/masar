<?php

declare(strict_types=1);

namespace App\Actions\Articles;

use App\Models\Article;
use App\Models\ArticleRevision;
use App\Models\User;

/**
 * Point-in-time snapshot, taken before every meaningful update.
 *
 * Stores the editorial substance only — not SEO fields, counters or timestamps,
 * which are either derived or uninteresting to restore. `status` is absent on
 * purpose: it is written only by TransitionArticleStatus, and a snapshot that
 * carried it would let a restore move a story through the pipeline.
 *
 * Readable since 2026-12-08: RevisionsRelationManager lists these on the
 * article's Edit page, RevisionDiff shows what moved, and
 * RestoreArticleRevision puts one back.
 */
class CreateArticleRevision
{
    /**
     * Snapshot only when the editorial substance differs from the last one.
     *
     * There was no such check, so opening a story and pressing save with no
     * change wrote a full JSON copy of it, every time, for ever.
     */
    public function ifChanged(Article $article, User $actor, ?string $note = null): ?ArticleRevision
    {
        $latest = $article->revisions()->latest('id')->first();

        if ($latest !== null && $latest->snapshot == $this->snapshot($article)) {
            return null;
        }

        return $this($article, $actor, $note);
    }

    public function __invoke(Article $article, User $actor, ?string $note = null): ArticleRevision
    {
        return $article->revisions()->create([
            'user_id' => $actor->getKey(),
            'change_note' => $note,
            'snapshot' => $this->snapshot($article),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(Article $article): array
    {
        return [
            'title' => $article->title,
            'subtitle' => $article->subtitle,
            'summary' => $article->summary,

            // The four fields that carry the Information → Understanding →
            // Opportunity journey. Losing these to a bad edit is the worst case.
            'why_it_matters' => $article->why_it_matters,
            'business_impact' => $article->business_impact,
            'opportunity' => $article->opportunity,
            'key_numbers' => $article->key_numbers,

            'blocks' => $article->blocks()
                ->orderBy('sort_order')
                ->get(['type', 'data', 'sort_order'])
                ->toArray(),

            'sources' => $article->sources()
                ->orderBy('sort_order')
                ->get(['title', 'url', 'publisher', 'source_type', 'accessed_at', 'sort_order'])
                ->toArray(),
        ];
    }
}
