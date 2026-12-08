<?php

declare(strict_types=1);

use App\Enums\ArticleStatus;
use App\Enums\TranslationStatus;
use App\Models\Article;
use App\Models\HomepageLayout;
use App\Models\Issue;
use App\Models\IssueStory;
use Illuminate\Http\UploadedFile;

/*
 * An issue was a featured topic: the newest article as a cover, the rest
 * grouped by category and called chapters. Everything on the page was
 * inferred, so nothing on it could be decided — least of all the order, which
 * is the one thing an issue is.
 *
 * These cover what an editor can now decide and a reader now sees, and the two
 * states that used to be impossible to express: a scheduled issue, and a story
 * that exists in one edition and not another.
 */
beforeEach(function (): void {
    HomepageLayout::factory()->create(['is_active' => true]);
    config()->set('masar.locales.en.enabled', true);
});

function liveIssue(array $stories = [], array $attributes = []): Issue
{
    $issue = Issue::factory()->live()->withWords()->create($attributes);
    $issue->addMedia(UploadedFile::fake()->image('cover.jpg', 120, 164))->toMediaCollection('cover');

    foreach ($stories as $index => $story) {
        IssueStory::factory()->create([
            'issue_id' => $issue->getKey(),
            'translation_group_id' => $story['group'],
            'sort_order' => $story['order'] ?? $index,
            'chapter' => $story['chapter'] ?? null,
            'is_cover' => $story['cover'] ?? false,
        ]);
    }

    return $issue->fresh();
}

function issueStory(array $attributes = []): Article
{
    return publishableArticle(array_merge([
        'status' => ArticleStatus::Published,
        'published_at' => now()->subDay(),
    ], $attributes))->fresh();
}

/** The same story in another edition: same group, its own row. */
function issueStoryIn(Article $source, string $locale): Article
{
    return Article::factory()->published()->create([
        'locale' => $locale,
        'translation_group_id' => $source->translation_group_id,
        'source_article_id' => $source->getKey(),
        'translation_status' => TranslationStatus::Reviewed,
        'category_id' => $source->category_id,
        'slug' => $source->slug,
    ]);
}

it('renders an issue by its number, its cover and its editor’s letter', function (): void {
    $story = issueStory();
    $issue = liveIssue([['group' => $story->translation_group_id, 'cover' => true]]);

    $this->get("/ar/issues/{$issue->slug}")
        ->assertOk()
        ->assertSee(__('pages.issues.number', ['number' => $issue->number], 'ar'), false)
        ->assertSee((string) $issue->translate('name'), false)
        ->assertSee(__('pages.issues.editor_note', [], 'ar'), false)
        ->assertSee('لماذا هذه القصص، مجتمعةً، الآن.', false)
        ->assertSee($story->title, false);
});

it('keeps the editor’s order and chapters, not the calendar’s', function (): void {
    // Three stories, published oldest-last so "newest first" would reverse the
    // editor's order. The order on the page is the editor's.
    $first = issueStory(['published_at' => now()->subDays(9)]);
    $second = issueStory(['published_at' => now()->subDays(5)]);
    $third = issueStory(['published_at' => now()->subDay()]);

    $issue = liveIssue([
        ['group' => $first->translation_group_id, 'order' => 1, 'chapter' => 'الباب الأول'],
        ['group' => $second->translation_group_id, 'order' => 2, 'chapter' => 'الباب الأول'],
        ['group' => $third->translation_group_id, 'order' => 3, 'chapter' => 'الباب الثاني'],
    ]);

    $html = $this->get("/ar/issues/{$issue->slug}")->assertOk()->getContent();

    expect(strpos($html, $first->title))->toBeLessThan(strpos($html, $second->title))
        ->and(strpos($html, $second->title))->toBeLessThan(strpos($html, $third->title))
        ->and(strpos($html, 'الباب الأول'))->toBeLessThan(strpos($html, 'الباب الثاني'));
});

it('names the cover story the editor chose, not the newest piece', function (): void {
    $older = issueStory(['published_at' => now()->subDays(9)]);
    $newest = issueStory(['published_at' => now()->subHour()]);

    $issue = liveIssue([
        ['group' => $older->translation_group_id, 'order' => 1, 'cover' => true],
        ['group' => $newest->translation_group_id, 'order' => 2],
    ]);

    $html = $this->get("/ar/issues/{$issue->slug}")->assertOk()->getContent();

    expect(strpos($html, __('pages.issues.cover_story', [], 'ar')))->toBeLessThan(strpos($html, $older->title))
        ->and(strpos($html, $older->title))->toBeLessThan(strpos($html, $newest->title));
});

it('lists live issues on the index, and says so when there are none', function (): void {
    $this->get('/ar/issues')->assertOk()->assertSee(__('pages.issues.empty', [], 'ar'), false);

    $issue = liveIssue();

    $this->get('/ar/issues')
        ->assertOk()
        ->assertSee((string) $issue->translate('name'), false)
        ->assertDontSee(__('pages.issues.empty', [], 'ar'), false);
});

it('does not serve an issue that is scheduled or unpublished', function (): void {
    $scheduled = Issue::factory()->scheduled()->withWords()->create();
    $draft = Issue::factory()->draft()->withWords()->create();

    foreach ([$scheduled, $draft] as $issue) {
        $this->get("/ar/issues/{$issue->slug}")->assertNotFound();
        $this->get('/ar/issues')->assertOk()->assertDontSee((string) $issue->translate('name'), false);
    }
});

it('renders the same issue in another edition with that edition’s stories', function (): void {
    $source = issueStory();
    $english = issueStoryIn($source, 'en');

    $issue = liveIssue([['group' => $source->translation_group_id, 'cover' => true]]);

    $this->get("/ar/issues/{$issue->slug}")->assertOk()->assertSee($source->title, false);
    $this->get("/en/issues/{$issue->slug}")->assertOk()->assertSee($english->title, false);
});

it('leaves out a story that has no row in this edition', function (): void {
    // The fallback policy everywhere else on the site: no URL in one edition
    // ever serves another edition's text.
    $arabicOnly = issueStory();
    $issue = liveIssue([['group' => $arabicOnly->translation_group_id, 'order' => 1]]);

    $this->get("/ar/issues/{$issue->slug}")->assertOk()->assertSee($arabicOnly->title, false);
    $this->get("/en/issues/{$issue->slug}")->assertOk()->assertDontSee($arabicOnly->title, false);
});

it('leaves out a story that has been unpublished since the issue was built', function (): void {
    $pulled = issueStory();
    $kept = issueStory();

    $issue = liveIssue([
        ['group' => $pulled->translation_group_id, 'order' => 1],
        ['group' => $kept->translation_group_id, 'order' => 2],
    ]);

    $pulled->forceFill(['status' => ArticleStatus::Archived])->save();

    $this->get("/ar/issues/{$issue->slug}")
        ->assertOk()
        ->assertDontSee($pulled->title, false)
        ->assertSee($kept->title, false);
});

it('refuses to delete a published issue, and allows it once unpublished', function (): void {
    $issue = liveIssue();
    $editor = staff('editor');

    expect($editor->can('delete', $issue))->toBeFalse();

    $issue->forceFill(['is_published' => false])->save();

    expect($editor->can('delete', $issue->fresh()))->toBeTrue();
});

it('keeps issue composition out of the hands of a user who may only edit articles', function (): void {
    $issue = liveIssue();

    // The SEO role carries article.update.any and not homepage.manage: editing
    // every word of a story is not deciding what the magazine leads with.
    expect(staff('seo')->can('update', $issue))->toBeFalse()
        ->and(staff('editor')->can('update', $issue))->toBeTrue();
});
