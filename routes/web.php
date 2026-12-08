<?php

declare(strict_types=1);

use App\Http\Controllers\Web;
use App\Http\Middleware\SetAdminLocale;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public site
|--------------------------------------------------------------------------
| Every public URL carries its locale prefix. These names are the only place a
| MASAR URL is defined — EntityUrl resolves through route() and nothing else
| builds a path by hand.
|
| Order matters: the fixed sections must be declared before the {category}
| catch-all, or `/ar/topics/vision-2030` would be read as a category called
| "topics" containing an article called "vision-2030".
*/

/*
 * The locale segment is constrained to known codes at the router, not just
 * validated in middleware. Without this, `/{locale}` matches `sitemap.xml` and
 * swallows every top-level file route declared after it.
 */
Route::middleware('locale')
    ->prefix('{locale}')
    ->whereIn('locale', array_keys((array) config('masar.locales')))
    ->name('web.')
    ->group(function (): void {
        Route::get('/', Web\HomeController::class)->name('home');

        // Inside the group and before the {category} catch-all, or `/ar/rss.xml`
        // would be read as a category named "rss.xml".
        Route::get('/rss.xml', [Web\FeedController::class, 'locale'])->name('rss.locale');

        Route::get('/search', Web\SearchController::class)->middleware('throttle:search')->name('search');
        Route::get('/markets', Web\MarketsController::class)->name('markets');
        Route::get('/video', [Web\VideoController::class, 'index'])->name('video.index');
        Route::get('/newsletter', Web\NewsletterController::class)->name('newsletter');

        /*
         * Declared here, above the {category} catch-all: `/ar/newsletter/subscribe`
         * is two segments and would otherwise be read as an article called
         * "subscribe" inside a category called "newsletter".
         *
         * Throttled by the `newsletter` limiter. Double opt-in means a stranger
         * can cause mail to be sent to an address they do not own, so the rate
         * limit is a safety control here, not a capacity one — the per-address
         * cooling-off window in SubscribeToNewsletter is the other half.
         */
        Route::post('/newsletter/subscribe', [Web\NewsletterSubscriptionController::class, 'store'])
            ->middleware('throttle:newsletter')
            ->name('newsletter.subscribe');

        Route::get('/newsletter/confirm/{subscriber}', [Web\NewsletterSubscriptionController::class, 'confirm'])
            ->middleware('signed')
            ->name('newsletter.confirm');

        /*
         * Unsubscribe is two steps, and the GET does nothing.
         *
         * Mail clients and security scanners fetch every link in a message
         * before a human sees it. A GET that unsubscribed on request would drop
         * real readers off the list without anyone clicking. So the GET renders
         * a button and the POST is the act — which is also the shape RFC 8058
         * one-click unsubscribe expects.
         */
        Route::get('/newsletter/unsubscribe/{subscriber}', [Web\NewsletterSubscriptionController::class, 'unsubscribe'])
            ->middleware('signed')
            ->name('newsletter.unsubscribe');

        Route::post('/newsletter/unsubscribe/{subscriber}', [Web\NewsletterSubscriptionController::class, 'destroy'])
            ->middleware('signed')
            ->name('newsletter.unsubscribe.confirm');
        Route::get('/about', [Web\PageController::class, 'about'])->name('about');
        Route::get('/contact', [Web\PageController::class, 'contact'])->name('contact');
        Route::get('/editorial-standards', [Web\PageController::class, 'editorialStandards'])->name('editorial-standards');

        // Seeded footer links pointed at these three for the life of the
        // project and every one of them 404'd.
        Route::get('/corrections', [Web\PageController::class, 'corrections'])->name('corrections');
        Route::get('/advertise', [Web\PageController::class, 'advertise'])->name('advertise');
        Route::get('/privacy', [Web\PageController::class, 'privacy'])->name('privacy');
        Route::get('/terms', [Web\PageController::class, 'terms'])->name('terms');
        Route::get('/cookies', [Web\PageController::class, 'cookies'])->name('cookies');
        Route::get('/team', [Web\PageController::class, 'team'])->name('team');

        // Click-through for an advertisement. A redirect rather than a direct
        // link, so a click is counted once, server-side, without any script on
        // the page and without the advertiser learning anything we did not
        // choose to send.
        Route::get('/ads/{creative}/click', Web\AdClickController::class)
            ->whereNumber('creative')
            ->name('ads.click');

        Route::get('/opportunities', [Web\OpportunityController::class, 'index'])->name('opportunities.index');
        Route::get('/opportunities/{slug}', [Web\OpportunityController::class, 'show'])->name('opportunity.show');

        // Reports keep their article URL; this is the index and the download.
        // Both before the catch-all, which would otherwise read /reports as a
        // category slug.
        Route::get('/reports', [Web\ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/{slug}/download', [Web\ReportController::class, 'download'])->name('report.download');

        Route::get('/topics/{slug}', Web\TopicController::class)->name('topic.show');
        Route::get('/companies/{slug}', Web\CompanyController::class)->name('company.show');
        Route::get('/people/{slug}', Web\PersonController::class)->name('person.show');
        Route::get('/authors/{author}', Web\AuthorController::class)->name('author.show');
        Route::get('/issues', [Web\IssueController::class, 'index'])->name('issues.index');
        Route::get('/issues/{slug}', [Web\IssueController::class, 'show'])->name('issue.show');

        // Catch-all last: a two-segment path is a category, three is an article.
        Route::get('/{category}', Web\CategoryController::class)->name('category.show');
        Route::get('/{category}/{slug}', Web\ArticleController::class)->name('article.show');
    });

/*
 * Feeds and robots sit outside the locale prefix where they are conventional,
 * and inside it where a reader-facing feed needs one.
 */
Route::get('/robots.txt', Web\RobotsController::class)->name('web.robots');
Route::get('/sitemap.xml', [Web\SitemapController::class, 'index'])->name('web.sitemap');
Route::get('/news-sitemap.xml', [Web\SitemapController::class, 'news'])->name('web.sitemap.news');
Route::get('/rss.xml', [Web\FeedController::class, 'index'])->name('web.rss');

/*
 * The bare root picks a locale from Accept-Language rather than assuming one —
 * and falls back to the default when the header offers nothing we publish.
 */
Route::get('/', Web\RootRedirectController::class)->name('web.root');

/*
 * Homepage preview for the composer. Admin-guarded and deliberately not part of
 * the public route set: it renders any layout, active or not, so an editor can
 * see a scheduled front page before it goes live.
 */
Route::get('/admin/homepage/preview/{layout}', Web\HomepagePreviewController::class)
    // Outside the panel, so the panel's locale middleware is named here.
    ->middleware(['web', 'auth', SetAdminLocale::class])
    ->name('admin.homepage.preview');
