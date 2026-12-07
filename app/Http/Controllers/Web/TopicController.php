<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Models\Topic;
use App\Queries\EntityProfileQuery;
use App\Queries\PublishedArticlesQuery;
use App\Support\PublishedContent;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class TopicController
{
    public function __invoke(string $locale, string $slug): View
    {
        $topic = Topic::query()->where('slug', $slug)->with('translations')->first();

        if ($topic === null) {
            throw new NotFoundHttpException;
        }

        // Who turns up in this topic's coverage. A topic is not a mentionable
        // entity — it links through `article_topic` — so the question runs the
        // other way round: given these articles, which entities appear in them.
        [$articleSql, $articleBindings] = PublishedContent::articleCondition();

        $articleIds = DB::table('article_topic')
            ->join('articles', 'articles.id', '=', 'article_topic.article_id')
            ->where('article_topic.topic_id', $topic->getKey())
            // Unfiltered, this was every article ever tagged with the topic,
            // in every edition, at every status — so the entity rail was built
            // from ideas and drafts a reader cannot open.
            ->where('articles.locale', $locale)
            ->whereRaw($articleSql, $articleBindings)
            ->select('article_topic.article_id');

        return view('pages.topic', [
            'topic' => $topic,
            'entities' => EntityProfileQuery::entitiesInArticles($articleIds, perType: 5),
            'articles' => PublishedArticlesQuery::make()
                ->forLocale($locale)->withTopic($topic)->latest()
                ->paginate((int) setting('editorial.articles_per_page')),
        ]);
    }
}
