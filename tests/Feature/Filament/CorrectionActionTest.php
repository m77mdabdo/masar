<?php

declare(strict_types=1);

use App\Enums\ArticleStatus;
use App\Filament\Resources\Articles\Pages\EditArticle;
use App\Models\Correction;
use Filament\Actions\Testing\TestAction;

use function Pest\Livewire\livewire;

/*
 * The panel, not the policy: a policy test passes whether or not anything
 * invokes the policy, which is how three ArticlePolicy methods shipped with no
 * caller at all (docs/DEFERRED.md, "Orphaned policy methods").
 */
it('offers the correction button on a published story to someone who may correct one', function (): void {
    $article = publishableArticle(['status' => ArticleStatus::Published, 'published_at' => now()->subDay()]);

    $this->actingAs(staff('editor'));

    livewire(EditArticle::class, ['record' => $article->getKey()])
        ->assertActionVisible(TestAction::make('recordCorrection'));
});

it('hides it on a story no reader has seen', function (): void {
    $article = publishableArticle(['status' => ArticleStatus::Ready]);

    $this->actingAs(staff('editor'));

    livewire(EditArticle::class, ['record' => $article->getKey()])
        ->assertActionHidden(TestAction::make('recordCorrection'));
});

it('hides it from a user who may edit the story but may not correct it', function (): void {
    $article = publishableArticle(['status' => ArticleStatus::Published, 'published_at' => now()->subDay()]);

    // The SEO role carries article.update.any and no correction permission.
    $this->actingAs(staff('seo'));

    livewire(EditArticle::class, ['record' => $article->getKey()])
        ->assertActionHidden(TestAction::make('recordCorrection'));
});

it('writes the correction from the panel, with the editor who recorded it', function (): void {
    $article = publishableArticle(['status' => ArticleStatus::Published, 'published_at' => now()->subDay()]);
    $editor = staff('editor');

    $this->actingAs($editor);

    livewire(EditArticle::class, ['record' => $article->getKey()])
        ->callAction(TestAction::make('recordCorrection'), [
            'is_material' => true,
            'previous_text' => 'ارتفعت الإيرادات 12%',
            'corrected_text' => 'ارتفعت الإيرادات 1.2%',
            'reason' => 'خطأ في نقل الرقم.',
        ]);

    $correction = Correction::query()->sole();

    expect($correction->article_id)->toBe($article->getKey())
        ->and($correction->is_material)->toBeTrue()
        ->and($correction->previous_text)->toBe('ارتفعت الإيرادات 12%')
        ->and($correction->corrected_text)->toBe('ارتفعت الإيرادات 1.2%')
        ->and($correction->corrected_by)->toBe($editor->getKey());
});
