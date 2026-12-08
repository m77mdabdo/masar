<?php

declare(strict_types=1);

namespace App\Queries;

use App\Models\Article;
use App\Models\Issue;
use App\Models\IssueStory;
use Illuminate\Support\Collection;

/**
 * An issue's stories, in the editor's order, in one edition.
 *
 * The pivot holds `translation_group_id`, so this is where the story becomes a
 * row: one query for the groups and one for the articles, ordered in PHP by the
 * pivot rather than by a join — an issue holds tens of stories, not thousands,
 * and the editor's order is not expressible as a SQL sort over the article
 * table without a join nobody else needs.
 *
 * A story with no row in this edition is absent, which is the fallback policy
 * everywhere else on the site: no URL in one edition ever serves another
 * edition's text.
 */
final class IssueStoriesQuery
{
    /**
     * @return Collection<int, Article> each carrying `issue_chapter` and
     *                                  `issue_is_cover`
     */
    public function __invoke(Issue $issue, string $locale): Collection
    {
        $places = $issue->stories()->get()->keyBy('translation_group_id');

        if ($places->isEmpty()) {
            return collect();
        }

        return PublishedArticlesQuery::make()
            ->forLocale($locale)
            ->builder()
            ->whereIn('translation_group_id', $places->keys())
            ->get()
            ->map(function (Article $article) use ($places): Article {
                /** @var IssueStory $place */
                $place = $places[$article->translation_group_id];

                // Set, not cast: these belong to the article's place in this
                // issue, not to the article.
                $article->setAttribute('issue_chapter', $place->chapter);
                $article->setAttribute('issue_is_cover', $place->is_cover);
                $article->setAttribute('issue_sort_order', $place->sort_order);

                return $article;
            })
            ->sortBy('issue_sort_order')
            ->values();
    }
}
