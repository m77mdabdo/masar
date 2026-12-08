<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Models\Issue;
use App\Queries\PublishedArticlesQuery;
use Illuminate\Contracts\View\View;

/**
 * The newsletter surface.
 *
 * The archive below the form lists the magazine's issues, and says so. It used
 * to list featured topics under a heading the English edition translated as
 * "Past issues" — a claim no edition could keep, because the weekly newsletter
 * has never sent one. The Arabic had been reworded to «ملفات سابقة» in an
 * earlier sweep and the other five editions had not, which is how a claim
 * survives a correction: in the translations.
 */
class NewsletterController
{
    public function __invoke(string $locale): View
    {
        return view('pages.newsletter', [
            'recent' => PublishedArticlesQuery::make()
                ->forLocale($locale)->latest()->limit(4)->get(),
            'issues' => Issue::query()
                ->live()
                ->with(['translations', 'media'])
                ->withCount('stories')
                ->orderByDesc('number')
                ->take(6)
                ->get(),
        ]);
    }
}
