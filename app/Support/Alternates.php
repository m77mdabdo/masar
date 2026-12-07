<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Article;
use Illuminate\Support\Facades\Route;

/**
 * The other editions of the page being shown, and only the ones that exist.
 *
 * One answer for three consumers — hreflang in <head>, the language switcher
 * and the sitemap — because an alternate that a crawler is told about and a
 * reader cannot reach (or the reverse) is the same defect seen from two sides.
 *
 * Fallback policy: a language with no version of this page is simply absent.
 * The switcher then offers that edition's front page, labelled as such; no
 * URL in one edition ever serves another edition's text.
 */
final class Alternates
{
    /**
     * A story's editions: itself plus every published translation, in enabled
     * editions only. A draft is not an alternate — its URL 404s.
     *
     * @return array<string, string> code => absolute URL
     */
    public static function forArticle(Article $article, bool $indexableOnly = false): array
    {
        $urls = app(EntityUrl::class);

        return Article::query()->published()
            // The switcher offers every published translation: an edition an
            // editor marked noindex still exists and a reader may still want
            // it. The <link rel="alternate"> set may not, because an hreflang
            // cluster that names a noindex page is discarded whole.
            ->when($indexableOnly, fn ($q) => $q->where('noindex', false))
            ->where('translation_group_id', $article->translation_group_id)
            ->whereIn('locale', Locales::enabled())
            ->with('category')
            ->get()
            ->mapWithKeys(fn (Article $a): array => [$a->locale => $urls->for($a, $a->locale, true)])
            ->sortKeys()
            ->all();
    }

    /**
     * Any other page under the locale prefix: the same route in each enabled
     * edition. Structured pages (sections, topics, companies, the static
     * pages) exist in every edition; what they list is that edition's own.
     *
     * @return array<string, string>
     */
    public static function forCurrentRoute(): array
    {
        $route = Route::current();

        if ($route === null || $route->getName() === null || ! array_key_exists('locale', $route->parameters())) {
            return [];
        }

        // The reader's search and filters travel with them: switching the
        // language of a results page lands on the same results.
        $query = request()->getQueryString();
        $out = [];
        foreach (Locales::enabled() as $code) {
            $url = route($route->getName(), array_merge($route->parameters(), ['locale' => $code]), true);
            $out[$code] = $query ? $url.'?'.$query : $url;
        }

        return $out;
    }

    /**
     * The same set, as canonical URLs.
     *
     * hreflang annotations have to name canonical URLs. The canonical tag is
     * url()->current(), which drops the query string; this answer kept it, so
     * on /ar/opportunities?sector=energy the canonical said one thing and the
     * self-referential hreflang said another, and a cluster whose members
     * disagree with their own canonicals is thrown away.
     *
     * The switcher keeps the query — a reader changing edition mid-search
     * should land on the same search — so the two answers are built from one
     * set rather than one answer serving two jobs it cannot both do.
     *
     * @param  array<string, string>  $alternates
     * @return array<string, string>
     */
    public static function canonical(array $alternates): array
    {
        return array_map(
            static fn (string $url): string => (string) strtok($url, '?'),
            $alternates,
        );
    }
}
