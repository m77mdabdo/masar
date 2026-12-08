<?php

declare(strict_types=1);

use App\Enums\ArticleStatus;
use App\Filament\Resources\Media\MediaResource;
use App\Filament\Resources\Media\Pages\EditMedia;
use App\Filament\Resources\Media\Pages\ListMedia;
use App\Models\Issue;
use App\Models\Media;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;

use function Pest\Livewire\livewire;

/*
 * `media.manage` was a permission four roles held and nothing checked, because
 * there was no library for it to gate — a checkbox that granted no capability.
 * It was removed rather than left as a promise, and docs/DEFERRED.md said it
 * would return with something behind it.
 *
 * These cover what it now gates, and the one refusal that matters: an image
 * cannot be retired out from under a published page.
 */
function attachedImage(array $articleAttributes = []): Media
{
    $article = publishableArticle($articleAttributes)->fresh();

    /** @var Media $media */
    $media = $article->addMedia(UploadedFile::fake()->image('inline.jpg', 120, 68))
        ->withCustomProperties(['alt' => 'وصف الصورة', 'credit' => 'مصوّر / مصدر'])
        ->toMediaCollection('inline');

    return $media;
}

it('is open to a designer and closed to a writer', function (): void {
    // The designer is the role the permission came back for. A writer has no
    // business re-crediting the library.
    expect(MediaResource::canViewAny())->toBeFalse();

    $this->actingAs(staff('designer'));
    expect(MediaResource::canViewAny())->toBeTrue();

    $this->actingAs(staff('writer'));
    expect(MediaResource::canViewAny())->toBeFalse();
});

it('lists what we hold, with what each image illustrates', function (): void {
    // A short title on purpose: the column truncates at 60 characters, and the
    // factory's Arabic headlines are sometimes longer than that — which is how
    // this test passed on one run and failed on the next.
    $media = attachedImage(['title' => 'تقرير قصير']);

    $this->actingAs(staff('designer'));

    livewire(ListMedia::class)
        ->assertCanSeeTableRecords([$media])
        ->assertSee('تقرير قصير');
});

it('finds the images a reader using a screen reader cannot see', function (): void {
    // The publish gate asks about an article's hero alt text and nothing else,
    // so an inline image with no alt passes every check the project has. This
    // filter is the only way to find one.
    $described = attachedImage();

    $bare = attachedImage();
    $bare->forceFill(['custom_properties' => []])->save();

    $this->actingAs(staff('designer'));

    livewire(ListMedia::class)
        ->filterTable('missing_alt')
        ->assertCanSeeTableRecords([$bare->fresh()])
        ->assertCanNotSeeTableRecords([$described]);
});

it('records a credit without opening the article it belongs to', function (): void {
    $media = attachedImage();

    $this->actingAs(staff('designer'));

    livewire(EditMedia::class, ['record' => $media->getKey()])
        ->fillForm(['custom_properties' => ['alt' => 'وصف جديد', 'credit' => 'اعتماد جديد']])
        ->call('save');

    $media = $media->fresh();

    expect($media->getCustomProperty('alt'))->toBe('وصف جديد')
        ->and($media->getCustomProperty('credit'))->toBe('اعتماد جديد');
});

it('refuses to retire an image out from under a published article', function (): void {
    $live = attachedImage(['status' => ArticleStatus::Published, 'published_at' => now()->subDay()]);
    $draft = attachedImage(['status' => ArticleStatus::Writing]);

    $designer = staff('designer');

    expect($designer->can('delete', $live))->toBeFalse()
        ->and($designer->can('delete', $draft))->toBeTrue();
});

it('refuses to retire a live issue’s cover', function (): void {
    $issue = Issue::factory()->live()->withWords()->create();

    /** @var Media $cover */
    $cover = $issue->addMedia(UploadedFile::fake()->image('cover.jpg', 120, 164))->toMediaCollection('cover');

    $designer = staff('designer');
    expect($designer->can('delete', $cover))->toBeFalse();

    $issue->forceFill(['is_published' => false])->save();
    expect($designer->can('delete', $cover->fresh()))->toBeTrue();
});

it('hides the retire button on a published article’s image', function (): void {
    $live = attachedImage(['status' => ArticleStatus::Published, 'published_at' => now()->subDay()]);

    $this->actingAs(staff('designer'));

    livewire(ListMedia::class)
        ->assertActionHidden(TestAction::make('delete')->table($live))
        ->assertActionVisible(TestAction::make('edit')->table($live));
});

it('creates nothing: an image arrives attached to what it illustrates', function (): void {
    expect(MediaResource::canCreate())->toBeFalse();

    $this->actingAs(staff('super_admin'));
    expect(MediaResource::canCreate())->toBeFalse();
});
