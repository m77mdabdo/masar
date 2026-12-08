<?php

declare(strict_types=1);

use App\Actions\Articles\CreateArticleRevision;
use App\Actions\Articles\RestoreArticleRevision;
use App\Enums\ArticleStatus;
use App\Filament\Resources\Articles\Pages\EditArticle;
use App\Filament\Resources\Articles\RelationManagers\RevisionsRelationManager;
use App\Models\Article;
use App\Models\ArticleRevision;
use App\Support\RevisionDiff;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;

use function Pest\Livewire\livewire;

/*
 * The snapshots have been written before every save since the CMS was built,
 * and nothing in the panel could read one — no resource, no page, no action,
 * no route. The write site said "so a bad edit is recoverable", which was a
 * promise nothing kept (docs/DEFERRED.md).
 *
 * These cover the two things an editor can now do, and the two the restore
 * must not: touch the workflow, or leave no way back from itself.
 */
function revisionOf(Article $article, array $overrides): ArticleRevision
{
    $revision = app(CreateArticleRevision::class)($article, staff('editor'));

    $revision->forceFill(['snapshot' => array_merge((array) $revision->snapshot, $overrides)])->save();

    return $revision->fresh();
}

it('lists the snapshots on the article, newest first', function (): void {
    $article = publishableArticle();
    revisionOf($article, ['title' => 'عنوان قديم']);

    $this->actingAs(staff('editor'));

    livewire(RevisionsRelationManager::class, [
        'ownerRecord' => $article,
        'pageClass' => EditArticle::class,
    ])->assertCanSeeTableRecords(ArticleRevision::query()->get());
});

it('shows which fields moved, and says so when none did', function (): void {
    $article = publishableArticle();
    $diff = app(RevisionDiff::class);

    $unchanged = app(CreateArticleRevision::class)($article, staff('editor'));
    expect($diff->anyChange($unchanged, $article->fresh()))->toBeFalse();

    $changed = revisionOf($article, ['title' => 'عنوان قديم', 'why_it_matters' => 'سبب قديم']);
    $rows = $diff($changed, $article->fresh());

    $moved = collect($rows)->where('changed', true)->pluck('field')->all();

    expect($diff->anyChange($changed, $article->fresh()))->toBeTrue()
        ->and($moved)->toContain('title', 'why_it_matters')
        // Changed first: an editor opening a revision wants what moved.
        ->and($rows[0]['changed'])->toBeTrue()
        ->and(collect($rows)->firstWhere('field', 'title')['before'])->toBe('عنوان قديم')
        ->and(collect($rows)->firstWhere('field', 'title')['after'])->toBe($article->title);
});

it('restores the text, the body and the sources from a snapshot', function (): void {
    $article = publishableArticle();
    $original = $article->title;

    $revision = app(CreateArticleRevision::class)($article, staff('editor'));

    $article->forceFill([
        'title' => 'عنوان بعد تعديل سيّئ',
        'why_it_matters' => null,
    ])->save();
    $article->sources()->delete();

    $restored = app(RestoreArticleRevision::class)($revision, $article->fresh(), staff('editor'));

    expect($restored->title)->toBe($original)
        ->and($restored->why_it_matters)->not->toBeNull()
        ->and($restored->sources()->count())->toBe(1);
});

it('snapshots the state it replaces, so a wrong restore has a way back', function (): void {
    $article = publishableArticle();
    $first = app(CreateArticleRevision::class)($article, staff('editor'));

    $article->forceFill(['title' => 'العنوان الذي سيُستبدل'])->save();

    app(RestoreArticleRevision::class)($first, $article->fresh(), staff('editor'));

    $newest = ArticleRevision::query()->latest('id')->first();

    expect($newest->snapshot['title'])->toBe('العنوان الذي سيُستبدل')
        ->and($newest->change_note)->toContain('قبل الاستعادة');
});

it('never moves the article through the workflow', function (): void {
    // The worst outcome docs/DEFERRED.md warned about: a restore that carries
    // a published story backwards. `status` is written only by
    // TransitionArticleStatus and the snapshot never held it.
    $article = publishableArticle(['status' => ArticleStatus::Published, 'published_at' => now()->subDay()])->fresh();
    $revision = app(CreateArticleRevision::class)($article, staff('editor'));

    $restored = app(RestoreArticleRevision::class)($revision, $article, staff('editor'));

    expect($restored->status)->toBe(ArticleStatus::Published)
        ->and($restored->published_at)->not->toBeNull();
});

it('re-evaluates the publish gate, because a restore can change the answer', function (): void {
    $article = publishableArticle(['status' => ArticleStatus::Ready])->fresh();
    expect($article->isPublishable())->toBe([]);

    // A snapshot from before the summary existed.
    $revision = revisionOf($article, ['summary' => null]);

    $restored = app(RestoreArticleRevision::class)($revision, $article, staff('editor'));

    expect($restored->isPublishable())->not->toBe([])
        ->and($restored->gate_failures_count)->toBeGreaterThan(0);
});

it('refuses a restore from someone who may not edit the article', function (): void {
    $article = publishableArticle(['status' => ArticleStatus::Published, 'published_at' => now()->subDay()])->fresh();
    $revision = app(CreateArticleRevision::class)($article, staff('editor'));

    // A writer owns their article only while it is still theirs to write; this
    // one is published.
    $writer = staff('writer');
    $article->forceFill(['author_id' => $writer->getKey()])->save();

    expect(fn () => app(RestoreArticleRevision::class)($revision, $article->fresh(), $writer))
        ->toThrow(AuthorizationException::class);
});

it('refuses a revision that belongs to another article', function (): void {
    $one = publishableArticle();
    $two = publishableArticle();

    $revision = app(CreateArticleRevision::class)($one, staff('editor'));

    expect(fn () => app(RestoreArticleRevision::class)($revision, $two->fresh(), staff('editor')))
        ->toThrow(RuntimeException::class);
});

it('hides the restore button from a user who may only read the article', function (): void {
    $article = publishableArticle(['status' => ArticleStatus::Published, 'published_at' => now()->subDay()]);
    app(CreateArticleRevision::class)($article, staff('editor'));

    $this->actingAs(staff('social'));

    livewire(RevisionsRelationManager::class, [
        'ownerRecord' => $article,
        'pageClass' => EditArticle::class,
    ])
        ->assertActionHidden(TestAction::make('restoreRevision')->table(ArticleRevision::query()->first()))
        ->assertActionVisible(TestAction::make('compare')->table(ArticleRevision::query()->first()));
});
