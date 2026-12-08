<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Models\Issue;
use App\Queries\IssueStoriesQuery;
use Illuminate\Contracts\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Issues: the index, and one issue.
 *
 * An issue used to be a featured topic — the newest article as a cover, the
 * rest grouped by category and called chapters. It read correctly and nothing
 * about it was an issue: no number, no date, no cover of its own, no editor's
 * letter, and no order but "newest first". It is a record now.
 *
 * Featured topics have not lost their page. They keep `/topics/{slug}`, which
 * is where they always belonged.
 */
class IssueController
{
    public function index(string $locale): View
    {
        return view('pages.issues', [
            'issues' => Issue::query()
                ->live()
                ->with(['translations', 'media'])
                ->orderByDesc('number')
                ->paginate(12),
        ]);
    }

    public function show(string $locale, string $slug, IssueStoriesQuery $stories): View
    {
        $issue = Issue::query()
            ->live()
            ->where('slug', $slug)
            ->with(['translations', 'media'])
            ->first();

        if ($issue === null) {
            throw new NotFoundHttpException;
        }

        $articles = $stories($issue, $locale);

        return view('pages.issue', [
            'issue' => $issue,
            // The cover story is the editor's choice, not the newest piece.
            // Without one the issue still renders: the cover image carries the
            // page and the stories start at the first chapter.
            'cover' => $articles->firstWhere('issue_is_cover', true),
            'chapters' => $articles
                ->reject(fn ($article): bool => (bool) $article->issue_is_cover)
                // Chapters in the order their first story appears, which is the
                // editor's order — not alphabetical, and not the order the
                // groupBy happens to produce from a re-sorted collection.
                ->groupBy(fn ($article): string => (string) ($article->issue_chapter ?? '')),
        ]);
    }
}
