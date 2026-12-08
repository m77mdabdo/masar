<?php

declare(strict_types=1);

use App\Actions\Articles\RecordCorrection;
use App\Enums\ArticleStatus;
use App\Exceptions\CorrectionNotAllowed;
use App\Models\Article;
use App\Models\Correction;
use App\Support\EntityUrl;
use Illuminate\Auth\Access\AuthorizationException;

/*
 * R12 (docs/ENGINEERING.md §5): a sentence on a public page describing what the
 * system does owes a test. The corrections page claims five things — the old
 * wording is kept, the new wording is kept, the date is kept, a material error
 * sits where the reader sees it before reading the story, and the log lists
 * every correction. One test each.
 */
function corrected(array $attributes = [], array $correction = []): Correction
{
    $article = publishableArticle(array_merge([
        'status' => ArticleStatus::Published,
        'published_at' => now()->subDay(),
    ], $attributes));

    return app(RecordCorrection::class)(
        $article->fresh(),
        staff('editor'),
        $correction['previous'] ?? 'ارتفعت الإيرادات 12%',
        $correction['corrected'] ?? 'ارتفعت الإيرادات 1.2%',
        $correction['reason'] ?? 'خطأ في نقل الرقم من البيان الأصلي.',
        $correction['material'] ?? false,
    );
}

it('shows the old wording, the new wording and the date on the story', function (): void {
    $correction = corrected();

    $this->get(app(EntityUrl::class)->for($correction->article->fresh(), 'ar'))
        ->assertOk()
        ->assertSee('ارتفعت الإيرادات 12%', false)
        ->assertSee('ارتفعت الإيرادات 1.2%', false)
        ->assertSee('خطأ في نقل الرقم من البيان الأصلي.', false)
        ->assertSee($correction->corrected_at->format('Y-m-d'));
});

it('puts a material correction above the story and the rest below it', function (): void {
    // pages.corrections.how_body: a material correction goes "where the reader
    // sees it before reading the story". Position, not presence: both
    // placements render the same text, so only the order proves the claim.
    $at = function (string $html, string $key): int {
        $position = strpos($html, (string) __($key, [], 'ar'));
        expect($position)->not->toBeFalse("«{$key}» is not on the page at all");

        return (int) $position;
    };

    $material = corrected(correction: ['material' => true]);
    $html = $this->get(app(EntityUrl::class)->for($material->article->fresh(), 'ar'))->assertOk()->getContent();

    expect($at($html, 'article.corrections.material_heading'))
        ->toBeLessThan($at($html, 'article.summary.heading'));

    $minor = corrected();
    $html = $this->get(app(EntityUrl::class)->for($minor->article->fresh(), 'ar'))->assertOk()->getContent();

    expect($at($html, 'article.corrections.heading'))
        ->toBeGreaterThan($at($html, 'article.summary.heading'));
});

it('lists every correction in this edition on the corrections page', function (): void {
    $correction = corrected();

    $this->get('/ar/corrections')
        ->assertOk()
        ->assertSee(__('pages.corrections.log', [], 'ar'), false)
        ->assertSee($correction->article->title, false)
        ->assertSee('ارتفعت الإيرادات 1.2%', false)
        ->assertDontSee(__('pages.corrections.log_empty', [], 'ar'), false);
});

it('says the log is empty rather than printing a heading over nothing', function (): void {
    $this->get('/ar/corrections')
        ->assertOk()
        ->assertSee(__('pages.corrections.log_empty', [], 'ar'), false);
});

it('leaves another edition’s corrections out of this edition’s log', function (): void {
    $correction = corrected(['locale' => 'en']);

    $this->get('/ar/corrections')->assertOk()->assertDontSee($correction->previous_text, false);
    $this->get('/en/corrections')->assertOk()->assertSee($correction->previous_text, false);
});

it('keeps a correction out of the log while the story is not published', function (): void {
    // A correction cannot be recorded against an unpublished story at all, so
    // the only way one can exist against one is the story being pulled
    // afterwards. The log follows the story.
    $correction = corrected();
    $correction->article->forceFill(['status' => ArticleStatus::Archived])->save();

    $this->get('/ar/corrections')
        ->assertOk()
        ->assertSee(__('pages.corrections.log_empty', [], 'ar'), false);
});

it('records who corrected it and when, and dates the story itself', function (): void {
    $editor = staff('editor');
    $article = publishableArticle(['status' => ArticleStatus::Published, 'published_at' => now()->subDay()]);

    $correction = app(RecordCorrection::class)($article->fresh(), $editor, 'كان', 'صار');

    expect($correction->corrected_by)->toBe($editor->getKey())
        ->and($correction->corrected_at)->not->toBeNull()
        ->and($article->fresh()->updated_content_at)->not->toBeNull();
});

it('refuses a correction on a story no reader has seen', function (): void {
    $article = publishableArticle(['status' => ArticleStatus::Ready]);

    expect(fn () => app(RecordCorrection::class)($article, staff('editor'), 'كان', 'صار'))
        ->toThrow(CorrectionNotAllowed::class);

    expect(Correction::query()->count())->toBe(0);
});

it('refuses a correction that records no change, or only half of one', function (): void {
    $article = publishableArticle(['status' => ArticleStatus::Published, 'published_at' => now()->subDay()])->fresh();
    $editor = staff('editor');

    expect(fn () => app(RecordCorrection::class)($article, $editor, 'نفس النص', 'نفس النص'))
        ->toThrow(CorrectionNotAllowed::class)
        ->and(fn () => app(RecordCorrection::class)($article, $editor, '   ', 'صار'))
        ->toThrow(CorrectionNotAllowed::class);

    expect(Correction::query()->count())->toBe(0);
});

it('needs the correction permission, which editing any article does not carry', function (): void {
    $article = publishableArticle(['status' => ArticleStatus::Published, 'published_at' => now()->subDay()])->fresh();

    // The SEO role carries article.update.any and no correction permission:
    // someone who may edit every word of a published story may not announce
    // that the publication got it wrong.
    expect(staff('seo')->can('update', $article))->toBeTrue();

    expect(fn () => app(RecordCorrection::class)($article, staff('seo'), 'كان', 'صار'))
        ->toThrow(AuthorizationException::class);

    expect(Correction::query()->count())->toBe(0);
});

it('links from the story to the policy that explains the correction', function (): void {
    $correction = corrected();

    $this->get(app(EntityUrl::class)->for($correction->article->fresh(), 'ar'))
        ->assertOk()
        ->assertSee('href="'.route('web.corrections', 'ar').'"', false);
});

it('survives the account of whoever recorded it', function (): void {
    $correction = corrected();
    $correction->corrector->delete();

    expect($correction->fresh()->corrected_by)->toBeNull()
        ->and($correction->fresh()->previous_text)->toBe('ارتفعت الإيرادات 12%');

    $this->get('/ar/corrections')->assertOk()->assertSee('ارتفعت الإيرادات 12%', false);
});

it('is deleted with the story it corrects, and not before', function (): void {
    $correction = corrected();
    $article = $correction->article;

    $article->delete();
    expect(Correction::query()->whereKey($correction->getKey())->exists())->toBeTrue();

    Article::withTrashed()->whereKey($article->getKey())->first()->forceDelete();
    expect(Correction::query()->whereKey($correction->getKey())->exists())->toBeFalse();
});
