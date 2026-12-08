<?php

declare(strict_types=1);

namespace App\Actions\Articles;

use App\Enums\ArticleStatus;
use App\Exceptions\CorrectionNotAllowed;
use App\Models\Article;
use App\Models\Correction;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * The only writer of a correction.
 *
 * It records what the story said, what it says now, why, who and when. It does
 * not touch the body: an editor fixes the text in the article form, and this
 * records that it happened. Those are two acts and conflating them is how the
 * old arrangement lost the first one.
 */
final class RecordCorrection
{
    public function __invoke(
        Article $article,
        User $editor,
        string $previous,
        string $corrected,
        ?string $reason = null,
        bool $material = false,
    ): Correction {
        Gate::forUser($editor)->authorize('correct', $article);

        /*
         * Only a published story can be corrected. Changing a draft is
         * editing, and recording a correction against words no reader has
         * seen would put a line on the public log for a mistake that never
         * reached anybody — which makes the log less honest, not more.
         */
        if ($article->status !== ArticleStatus::Published) {
            throw CorrectionNotAllowed::notPublished();
        }

        $previous = trim($previous);
        $corrected = trim($corrected);

        if ($previous === '' || $corrected === '') {
            throw CorrectionNotAllowed::missingWording();
        }

        if ($previous === $corrected) {
            throw CorrectionNotAllowed::nothingChanged();
        }

        $correction = new Correction;

        $correction->forceFill([
            'article_id' => $article->getKey(),
            'is_material' => $material,
            'previous_text' => $previous,
            'corrected_text' => $corrected,
            'reason' => filled($reason) ? trim((string) $reason) : null,
            'corrected_by' => $editor->getKey(),
            'corrected_at' => now(),
        ])->save();

        /*
         * The byline dates the last change to the text, and a correction is
         * one. Written here rather than left to the article form, because a
         * correction may be recorded without the body changing in the same
         * save — a wrong credit, a wrong figure in a block.
         */
        $article->forceFill(['updated_content_at' => now()])->save();

        return $correction;
    }
}
