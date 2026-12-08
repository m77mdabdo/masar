<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Models\Article;
use App\Models\Category;
use App\Models\HomepageLayout;
use App\Models\Issue;
use App\Models\Opportunity;
use App\Queries\ComposeHomepage;
use App\Queries\IssueStoriesQuery;
use App\Support\MarketFigures;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * The front page. All resolution lives in ComposeHomepage — the same object the
 * admin composer previews through, so what an editor sees is what ships.
 *
 * The page also needs a handful of things no section owns: the ticker, the
 * indices the markets band names, the regions the intelligence band lists, and
 * the counts under the issue cover. They are fetched once and cached with the
 * composition, so the section count is still constant and the query count is
 * still bounded.
 */
class HomeController
{
    public function __invoke(string $locale, ComposeHomepage $compose, IssueStoriesQuery $issueStories): View
    {
        $layout = HomepageLayout::query()->active()->orderByDesc('id')->first()
            ?? HomepageLayout::query()->where('is_active', true)->first();

        $sections = $layout === null
            ? collect()
            : Cache::tags(['homepage', 'articles', "locale:{$locale}"])->remember(
                "homepage:{$layout->getKey()}:{$locale}",
                (int) config('masar.cache.homepage'),
                fn () => $compose($layout, $locale),
            );

        $chrome = Cache::tags(['homepage', 'articles', "locale:{$locale}"])->remember(
            "homepage:chrome:{$locale}",
            (int) config('masar.cache.homepage'),
            fn (): array => [
                // This edition's own, published and open: unfiltered it took the
                // newest row of any edition, closed or draft.
                'opportunityOfTheWeek' => Opportunity::query()
                    ->published()
                    ->open()
                    ->forLocale($locale)
                    ->with('industry')
                    ->newestFirst()
                    ->first(),

                // The tiles row is the site's map, so it takes the real
                // categories. Each borrows the newest hero in it — a category
                // has no media of its own.
                'categoryTiles' => Category::query()
                    ->with('translations')
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->limit(6)
                    ->get()
                    ->map(fn (Category $category): array => [
                        'category' => $category,
                        'media' => Article::query()
                            ->published()
                            ->where('category_id', $category->getKey())
                            ->whereNotNull('hero_media_id')
                            ->newestFirst()
                            ->with('heroMedia')
                            ->first()?->heroMedia,
                    ]),

                // Opportunities have no media of their own; the cards borrow
                // distinct heroes so none repeats inside the row.
                'opportunityMedia' => Article::query()
                    ->published()
                    ->whereNotNull('hero_media_id')
                    ->inRandomOrder()
                    ->limit(7)
                    ->with('heroMedia')
                    ->get()
                    ->map->heroMedia
                    ->filter()
                    ->values(),

                'topbarLinks' => [
                    ['label' => __('site.nav.about'), 'url' => route('web.about', $locale)],
                    ['label' => __('site.footer.editorial_standards'), 'url' => route('web.editorial-standards', $locale)],
                    ['label' => __('site.nav.contact'), 'url' => route('web.contact', $locale)],
                ],
            ],
        );

        // The newest published issue, and the stories its editor put in it.
        // The band used to render whatever articles the section resolved, which
        // meant the front page named a "special issue" that was not one.
        $issue = Issue::query()->live()->with(['translations', 'media'])->orderByDesc('number')->first();
        $stories = $issue === null ? collect() : $issueStories($issue, $locale);

        return view('pages.home', [
            'layout' => $layout,
            'sections' => $sections,
            // Every figure the page renders. No feed: an editor types them in
            // and they carry a date and a source, or they do not render.
            'figures' => app(MarketFigures::class),
            'issue' => $issue,
            'issueCoverStory' => $stories->firstWhere('issue_is_cover', true) ?? $stories->first(),
            'issueStats' => $this->issueStats($stories),
            ...$chrome,
        ]);
    }

    /**
     * The four counts under the issue cover, counted from the issue's own
     * stories — the ones an editor put in it, in this edition.
     *
     * @param  Collection<int, Article>  $items
     * @return array<string, int>
     */
    private function issueStats(Collection $items): array
    {
        if ($items->isEmpty()) {
            return [];
        }

        return [
            __('pages.issue.stories') => $items->count(),
            __('pages.issue.sections') => $items->pluck('category_id')->filter()->unique()->count(),
            __('pages.issue.writers') => $items->pluck('author_id')->filter()->unique()->count(),
            __('pages.issue.reading_minutes') => (int) $items->sum('reading_time'),
        ];
    }
}
