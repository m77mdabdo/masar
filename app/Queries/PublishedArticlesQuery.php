<?php

declare(strict_types=1);

namespace App\Queries;

use App\Models\Article;
use App\Models\Category;
use App\Models\Topic;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Every public-facing list of articles goes through here.
 *
 * The eager-load set is fixed and deliberate: a listing renders a headline, a
 * category name, a byline and a hero image, and nothing else. Blocks, revisions
 * and sources are never loaded — they are the heaviest relations we have and no
 * list has ever needed them.
 */
class PublishedArticlesQuery
{
    private Builder $query;

    public function __construct()
    {
        $this->query = Article::query()
            ->published()
            ->with([
                // category.translations, not just category: the listing shows the
                // category *name*, and loading the parent alone is an N+1 in disguise.
                'category:id,slug,color',
                'category.translations',
                'author:id,name,name_translations',
                'heroMedia',
            ]);
    }

    public static function make(): self
    {
        return new self;
    }

    public function forLocale(string $locale): self
    {
        $this->query->where('locale', $locale);

        return $this;
    }

    /**
     * Drop anything an editor has marked noindex.
     *
     * The flag is honoured by the page itself, so without this the article
     * says "do not index me" while the sitemap, the news sitemap and the feed
     * all submit it. A noindex URL in a sitemap is reported as an error, and
     * an hreflang cluster pointing at one is discarded.
     */
    public function indexable(): self
    {
        $this->query->where('noindex', false);

        return $this;
    }

    public function inCategory(Category|int $category): self
    {
        $this->query->where(
            'category_id',
            $category instanceof Category ? $category->getKey() : $category,
        );

        return $this;
    }

    public function withTopic(Topic|int $topic): self
    {
        $id = $topic instanceof Topic ? $topic->getKey() : $topic;

        $this->query->whereHas('topics', fn (Builder $q) => $q->whereKey($id));

        return $this;
    }

    /**
     * Articles mentioning any entity of a kind — a market, a company — by its
     * morph-map key. The left prefix of the same (entity_type, entity_id,
     * created_at) index serves this.
     *
     * A section page that names a subject has to filter on it. "Latest markets
     * coverage" over an unfiltered list is a heading that describes something
     * the query does not do.
     */
    public function mentioningAnyOf(string $morphKey): self
    {
        $this->query->whereHas(
            'mentions',
            fn (Builder $q) => $q->where('entity_type', $morphKey),
        );

        return $this;
    }

    /**
     * Articles mentioning a given entity, using the (entity_type, entity_id,
     * created_at) index on entity_mentions.
     */
    public function mentioning(Model $entity): self
    {
        $this->query->whereHas(
            'mentions',
            fn (Builder $q) => $q
                ->where('entity_type', $entity->getMorphClass())
                ->where('entity_id', $entity->getKey()),
        );

        return $this;
    }

    public function featured(bool $featured = true): self
    {
        $this->query->where('is_featured', $featured);

        return $this;
    }

    /**
     * @param  array<int, int>|int  $ids
     */
    public function excluding(array|int $ids): self
    {
        $ids = array_filter((array) $ids);

        if ($ids !== []) {
            $this->query->whereKeyNot($ids);
        }

        return $this;
    }

    /**
     * Newest first; equal times break on the original story's id, which is
     * the same in every edition. Breaking on the row's own id ordered stories
     * published at the same moment differently per edition — translations got
     * their ids in another order — so each edition's homepage drew different
     * stories into the same sections, and one fell out of the pool entirely.
     */
    public function latest(string $column = 'published_at'): self
    {
        $this->query->orderByDesc($column)
            ->orderByRaw('COALESCE(source_article_id, id) DESC');

        return $this;
    }

    public function limit(int $limit): self
    {
        $this->query->limit($limit);

        return $this;
    }

    /**
     * @return Collection<int, Article>
     */
    public function get(): Collection
    {
        return $this->query->get();
    }

    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return $this->query->paginate($perPage);
    }

    public function count(): int
    {
        return $this->query->count();
    }

    /**
     * Escape hatch for callers that need one more condition. Prefer adding a
     * named method here over reaching for this.
     */
    public function builder(): Builder
    {
        return $this->query;
    }
}
