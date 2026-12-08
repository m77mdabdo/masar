<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Issue;
use App\Models\IssueStory;
use Database\Seeders\Support\ImageCatalogue;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

/**
 * One demo issue, so the issue page and the front-page band have something to
 * render.
 *
 * Demo content, flagged and purgeable like every other seeded row. Unlike a
 * correction — which is an admission of error and is never invented — an issue
 * is a selection of stories, and selecting demo stories into a demo issue
 * invents nothing that was not already demo.
 *
 * It runs after the articles exist and after ImageLibrarySeeder, because the
 * cover is a real file from the catalogue rather than a placeholder.
 */
class IssueSeeder extends Seeder
{
    /**
     * The chapters, and how many stories each one takes. Named for the issue
     * they are in, which is what a chapter is.
     *
     * @var array<string, int>
     */
    private const CHAPTERS = [
        'الصورة الكبيرة' => 2,
        'ما تغيّر في السوق' => 3,
        'من يبني الآن' => 2,
    ];

    public function run(): void
    {
        if (Issue::query()->exists()) {
            $this->command?->info('IssueSeeder skipped: an issue already exists.');

            return;
        }

        // The source edition's rows: the pivot stores the story, and every
        // other edition renders its own row of it.
        $stories = Article::query()
            ->published()
            ->where('locale', config('masar.default_locale', 'ar'))
            ->orderByDesc('published_at')
            ->limit(1 + array_sum(self::CHAPTERS))
            ->get(['id', 'translation_group_id', 'title']);

        if ($stories->count() < 4) {
            $this->command?->warn('IssueSeeder skipped: not enough published stories to fill an issue.');

            return;
        }

        $issue = Issue::query()->create([
            'number' => 1,
            'slug' => 'issue-01',
            'published_at' => now()->subDays(3),
            'is_published' => true,
        ]);

        $this->words($issue);
        $this->cover($issue);

        $remaining = $stories->values();
        $cover = $remaining->shift();

        IssueStory::query()->create([
            'issue_id' => $issue->getKey(),
            'translation_group_id' => $cover->translation_group_id,
            'sort_order' => 0,
            'is_cover' => true,
        ]);

        $order = 1;

        foreach (self::CHAPTERS as $chapter => $take) {
            foreach ($remaining->splice(0, $take) as $story) {
                IssueStory::query()->create([
                    'issue_id' => $issue->getKey(),
                    'translation_group_id' => $story->translation_group_id,
                    'sort_order' => $order++,
                    'chapter' => $chapter,
                ]);
            }
        }

        $this->command?->info("Issue 1 seeded with {$order} stories.");
    }

    /**
     * The issue's words in all six editions.
     *
     * Machine-assisted and owner-authorised, like the rest of the demo
     * content's translations (docs/DEFERRED.md). None of it has been read by a
     * native speaker, and the edition notice says so on every page.
     */
    private function words(Issue $issue): void
    {
        $rows = [
            'ar' => ['العدد الأول', 'ما تغيّر فعلًا في الاقتصاد السعودي هذا الربع، وأين الفرصة.', 'جمعنا في هذا العدد القصص التي تُقرأ معًا: قرار، وسوق يتفاعل معه، وشركات تبني على أثره. الترتيب ترتيبنا، لا ترتيب التاريخ.'],
            'en' => ['Issue One', 'What actually changed in the Saudi economy this quarter, and where the opportunity is.', 'This issue gathers the stories that read together: a decision, a market responding to it, and the companies building on what follows. The order is ours, not the calendar’s.'],
            'fr' => ['Premier numéro', 'Ce qui a réellement changé dans l’économie saoudienne ce trimestre, et où se trouve l’opportunité.', 'Ce numéro réunit les articles qui se lisent ensemble : une décision, un marché qui y répond, et les entreprises qui bâtissent sur ce qui suit. L’ordre est le nôtre, pas celui du calendrier.'],
            'hi' => ['पहला अंक', 'इस तिमाही सऊदी अर्थव्यवस्था में वास्तव में क्या बदला, और अवसर कहाँ है।', 'इस अंक में वे कहानियाँ एक साथ हैं जो साथ पढ़ी जाती हैं: एक निर्णय, उस पर प्रतिक्रिया देता बाज़ार, और उसके बाद निर्माण करती कंपनियाँ। क्रम हमारा है, कैलेंडर का नहीं।'],
            'ur-pk' => ['پہلا شمارہ', 'اس سہ ماہی میں سعودی معیشت میں حقیقتاً کیا بدلا، اور موقع کہاں ہے۔', 'اس شمارے میں وہ کہانیاں اکٹھی ہیں جو ساتھ پڑھی جاتی ہیں: ایک فیصلہ، اس پر ردِعمل دیتی منڈی، اور اس کے بعد تعمیر کرتی کمپنیاں۔ ترتیب ہماری ہے، تاریخ کی نہیں۔'],
            'zh-hans' => ['第一期', '本季度沙特经济真正发生了什么变化，机会在哪里。', '本期把该放在一起读的报道放在一起：一项决策、回应它的市场，以及在其之后动工的公司。顺序由我们决定，而不是由日期决定。'],
        ];

        foreach ($rows as $locale => [$name, $description, $note]) {
            $issue->translations()->create([
                'locale' => $locale,
                'name' => $name,
                'description' => $description,
                'editor_note' => $note,
            ]);
        }
    }

    /**
     * A real cover from the image catalogue, credited like any other
     * photograph. Portrait if the catalogue has one; the stage crops to the
     * cover ratio either way.
     */
    private function cover(Issue $issue): void
    {
        $entry = collect(ImageCatalogue::entries())
            ->first(fn (array $image): bool => $image['orientation'] === 'portrait'
                && File::isFile(public_path('images/'.$image['file'])))
            ?? collect(ImageCatalogue::entries())
                ->first(fn (array $image): bool => File::isFile(public_path('images/'.$image['file'])));

        if ($entry === null) {
            $this->command?->warn('IssueSeeder: no catalogued image on disk, issue 1 has no cover.');

            return;
        }

        $issue->addMedia(public_path('images/'.$entry['file']))
            ->preservingOriginal()
            ->withCustomProperties([
                'alt' => $entry['alt'],
                'credit' => $entry['credit'],
                'source_file' => $entry['file'],
            ])
            ->toMediaCollection('cover');
    }
}
