<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Enums\ContentType;
use App\Models\Article;
use App\Queries\PublishedArticlesQuery;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The reports index, and the download.
 *
 * A report keeps the article URL it has always had — `/{locale}/{category}/{slug}`
 * — and is rendered there by a template of its own. Moving eight published
 * reports to `/reports/{slug}` would have meant two URLs for one document,
 * redirects for the old ones and a canonical to keep in step with them, for a
 * path segment nobody reads. What a report needs is a page that looks like a
 * report and a place that lists them, which is what this adds.
 */
class ReportController
{
    /**
     * Covers, newest first. This edition's reports only, like every other
     * listing on the site.
     */
    public function index(string $locale): View
    {
        return view('pages.reports', [
            'reports' => PublishedArticlesQuery::make()
                ->forLocale($locale)
                ->builder()
                ->where('content_type', ContentType::Report->value)
                ->with('media')
                ->latest('published_at')
                ->paginate(12),
        ]);
    }

    /**
     * The file itself.
     *
     * Always an attachment, never rendered: a PDF is not re-encoded on upload
     * (App\Rules\SafeDocument says what is and is not checked), so it must not
     * be opened in a browsing context on our origin. `nosniff` holds the
     * declared type, and the counter is incremented without touching
     * `updated_at` — a download is not an edit of the story.
     */
    public function download(string $locale, string $slug): StreamedResponse
    {
        /** @var Article|null $report */
        $report = Article::query()
            ->published()
            ->where('locale', $locale)
            ->where('slug', $slug)
            ->where('content_type', ContentType::Report->value)
            ->first();

        $file = $report?->reportFile();

        if ($report === null || $file === null) {
            throw new NotFoundHttpException;
        }

        // Through the disk, not the filesystem: the document disk is local
        // today and object storage in production, and a path on one is not a
        // path on the other.
        $disk = Storage::disk((string) $file->disk);
        $path = $file->getPathRelativeToRoot();

        if (! $disk->exists($path)) {
            throw new NotFoundHttpException;
        }

        // increment(), not save(): a download is not an edit of the story, and
        // `updated_at` is what the byline and the translation checks read.
        Article::query()->whereKey($report->getKey())->increment('report_downloads');

        return $disk->download(
            $path,
            $this->filename($report, (string) $file->file_name),
            [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
                'Content-Security-Policy' => "default-src 'none'; sandbox",
            ],
        );
    }

    /**
     * What the file is called once it is on the reader's disk.
     *
     * The stored name is whatever the editor uploaded, which is usually an
     * export name («تقرير نهائي v3.pdf»). The slug is ASCII by construction
     * and says what the document is.
     */
    private function filename(Article $report, string $stored): string
    {
        $extension = pathinfo($stored, PATHINFO_EXTENSION) ?: 'pdf';

        return $report->slug.'.'.$extension;
    }
}
