<?php

declare(strict_types=1);

use App\Enums\ArticleStatus;
use App\Enums\ContentType;
use App\Models\Article;
use App\Rules\SafeDocument;
use App\Support\EntityUrl;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
 * A report is a document we publish, and until now it was an article row with
 * a label: the same template, no cover, no file, nothing to download. These
 * cover what a reader now gets, and the two refusals that keep the page's
 * promises true — the gate will not publish a report without the file, and the
 * download route will not serve one that is not there.
 */
function pdfBytes(string $body = 'MASAR'): string
{
    return "%PDF-1.7\n1 0 obj\n<< /Type /Catalog >>\nendobj\n".$body."\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n";
}

function publishedReport(array $attributes = [], bool $withFile = true, bool $withCover = true): Article
{
    $article = publishableArticle(array_merge([
        'content_type' => ContentType::Report,
        'status' => ArticleStatus::Published,
        'published_at' => now()->subDay(),
        'report_pages' => 48,
        'report_period' => 'الربع الثالث 2026',
    ], $attributes))->fresh();

    if ($withCover) {
        $article->addMedia(UploadedFile::fake()->image('cover.jpg', 120, 164))->toMediaCollection('report_cover');
    }

    if ($withFile) {
        // A real file, not a media row: the download test reads it off the disk.
        $article->addMedia(UploadedFile::fake()->createWithContent('report.pdf', pdfBytes()))
            ->toMediaCollection('report_file');
    }

    return $article->fresh();
}

it('renders a report with its cover, its length and its download, not as a story', function (): void {
    $report = publishedReport();

    $this->get(app(EntityUrl::class)->for($report, 'ar'))
        ->assertOk()
        ->assertSee(__('pages.reports.download', [], 'ar'), false)
        ->assertSee('الربع الثالث 2026', false)
        ->assertSee(route('web.report.download', ['locale' => 'ar', 'slug' => $report->slug]), false);
});

it('lists published reports of this edition on the reports page', function (): void {
    $report = publishedReport();
    $story = publishableArticle(['status' => ArticleStatus::Published, 'published_at' => now()->subDay()]);

    $this->get('/ar/reports')
        ->assertOk()
        ->assertSee($report->title, false)
        ->assertDontSee($story->title, false)
        ->assertDontSee(__('pages.reports.empty', [], 'ar'), false);
});

it('says the index is empty rather than printing a heading over nothing', function (): void {
    $this->get('/ar/reports')->assertOk()->assertSee(__('pages.reports.empty', [], 'ar'), false);
});

it('leaves another edition’s reports off this edition’s index', function (): void {
    $report = publishedReport(['locale' => 'en']);

    $this->get('/ar/reports')->assertOk()->assertDontSee($report->title, false);
    $this->get('/en/reports')->assertOk()->assertSee($report->title, false);
});

it('serves the file as an attachment that no browser will render, and counts it', function (): void {
    $report = publishedReport();

    $response = $this->get(route('web.report.download', ['locale' => 'ar', 'slug' => $report->slug]));

    $response->assertOk()
        ->assertHeader('content-type', 'application/pdf')
        ->assertHeader('x-content-type-options', 'nosniff')
        ->assertDownload($report->slug.'.pdf');

    expect($report->fresh()->report_downloads)->toBe(1);
});

it('keeps the report file off the public media disk', function (): void {
    // The one thing the download route exists for: on the media disk the PDF
    // would also sit at a public URL a browser would happily render.
    $report = publishedReport();
    $file = $report->reportFile();

    expect($file?->disk)->toBe((string) config('masar.media.document_disk'))
        ->and(config('filesystems.disks.'.config('masar.media.document_disk').'.visibility'))->toBe('private')
        ->and(config('filesystems.disks.'.config('masar.media.document_disk').'.url'))->toBeNull();

    expect(Storage::disk((string) $file->disk)->exists($file->getPathRelativeToRoot()))->toBeTrue();
});

it('404s the download for a story that is not a report, or has no file', function (): void {
    $story = publishableArticle(['status' => ArticleStatus::Published, 'published_at' => now()->subDay()]);
    $this->get(route('web.report.download', ['locale' => 'ar', 'slug' => $story->slug]))->assertNotFound();

    $bare = publishedReport(withFile: false);
    $this->get(route('web.report.download', ['locale' => 'ar', 'slug' => $bare->slug]))->assertNotFound();
});

it('does not serve a report that is not published', function (): void {
    $report = publishedReport();
    $report->forceFill(['status' => ArticleStatus::Archived])->save();

    $this->get(route('web.report.download', ['locale' => 'ar', 'slug' => $report->slug]))->assertNotFound();
    $this->get('/ar/reports')->assertOk()->assertDontSee($report->title, false);
});

it('will not let a report publish promising a download it does not have', function (): void {
    $bare = publishableArticle([
        'content_type' => ContentType::Report,
        'status' => ArticleStatus::Ready,
    ])->fresh();

    expect($bare->isPublishable())->not->toBe([]);

    $bare->addMedia(UploadedFile::fake()->image('cover.jpg', 120, 164))->toMediaCollection('report_cover');
    expect($bare->fresh()->isPublishable())->not->toBe([]);

    $bare->addMedia(UploadedFile::fake()->createWithContent('report.pdf', pdfBytes()))
        ->toMediaCollection('report_file');

    expect($bare->fresh()->isPublishable())->toBe([]);
});

it('asks nothing extra of a story that is not a report', function (): void {
    $story = publishableArticle(['status' => ArticleStatus::Ready]);

    expect($story->isPublishable())->toBe([]);
});

it('refuses an upload that is not a PDF, is truncated, or carries active content', function (): void {
    $rule = new SafeDocument;
    $fails = function (string $bytes, string $name) use ($rule): bool {
        $path = tempnam(sys_get_temp_dir(), 'doc');
        file_put_contents($path, $bytes);
        $failed = false;
        $rule->validate('report_file', new UploadedFile($path, $name, 'application/pdf', null, true), function () use (&$failed): void {
            $failed = true;
        });

        return $failed;
    };

    expect($fails(pdfBytes(), 'report.pdf'))->toBeFalse()
        ->and($fails('<?php echo 1;', 'report.pdf'))->toBeTrue()
        ->and($fails("%PDF-1.7\nno end marker", 'report.pdf'))->toBeTrue()
        ->and($fails(str_replace('MASAR', '/JavaScript (app.alert(1))', pdfBytes()), 'report.pdf'))->toBeTrue();
});
