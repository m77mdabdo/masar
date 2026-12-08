<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\TranslationReviewStatus;
use App\Enums\TranslationStatus;
use App\Models\Article;
use App\Models\TranslationReview;

/**
 * Has a native speaker actually read this edition?
 *
 * The answer was computed inline in the editorial-standards view, which meant
 * the one page that discloses it was also the only page that could. Everywhere
 * else the reader's only signal was the demo badge — and that badge is
 * conditional on demo mode, which is switched off to launch. So the disclosure
 * was riding on something designed to be removed: turn demo mode off and a
 * French or Urdu reader would have nothing on any page telling them that every
 * word in front of them is unreviewed machine translation.
 *
 * Sponsored content is labelled everywhere it appears, and the build fails if a
 * card template is added without the badge. This is the same kind of promise
 * and it gets the same treatment.
 */
final class EditionReview
{
    /**
     * Resolved from the container, not called statically.
     *
     * It was static, with a static memo, and the memo outlived the request:
     * inside one test process the first answer for an edition was cached and
     * the page kept reporting it after the review was approved. A per-request
     * cache has to end with the request, and the container's singleton is what
     * knows when that is.
     *
     * @var array<string, bool>
     */
    private array $memo = [];

    /**
     * The source edition is written by people and needs no notice.
     */
    public function needsNotice(string $locale): bool
    {
        return $locale !== Locales::default() && ! $this->isReviewed($locale);
    }

    /**
     * Reviewed only when the interface is approved AND no published story in
     * this edition is still a machine-assisted translation. Either one alone
     * would let the page claim a review that covers half of what a reader sees.
     */
    public function isReviewed(string $locale): bool
    {
        if (array_key_exists($locale, $this->memo)) {
            return $this->memo[$locale];
        }

        if ($locale === Locales::default()) {
            return $this->memo[$locale] = true;
        }

        $statuses = TranslationReview::query()->where('locale', $locale)->pluck('status');

        $interfaceApproved = $statuses->isNotEmpty()
            && $statuses->every(fn ($status): bool => $status === TranslationReviewStatus::Approved);

        $machineStoriesLive = Article::query()
            ->published()
            ->where('locale', $locale)
            ->where('translation_status', TranslationStatus::OwnerAuthorized)
            ->exists();

        return $this->memo[$locale] = $interfaceApproved && ! $machineStoriesLive;
    }

    /**
     * Called by the two models the answer is built from, on save and delete,
     * so no caller has to remember that its write invalidated this.
     */
    public function forget(): void
    {
        $this->memo = [];
    }
}
