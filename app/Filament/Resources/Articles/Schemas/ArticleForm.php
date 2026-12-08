<?php

declare(strict_types=1);

namespace App\Filament\Resources\Articles\Schemas;

use App\Actions\Support\GenerateSlug;
use App\Enums\ArticleStatus;
use App\Enums\ContentType;
use App\Filament\Resources\Articles\Pages\EditArticle;
use App\Models\Article;
use App\Models\Topic;
use App\Rules\SafeDocument;
use App\Rules\SafeImage;
use Filament\Actions\Action;
use Filament\Forms\Components\Builder as BlockBuilder;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * The article form.
 *
 * Seven tabs rather than one long scroll: a story in progress is worked on in
 * passes — write, then differentiate, then tag entities, then SEO — and a single
 * column forces an editor to scroll past six sections to reach the one they came
 * for.
 *
 * `status` appears nowhere. It is written only by TransitionArticleStatus, and a
 * form field would be a second, unaudited write path.
 */
class ArticleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Tabs::make('article')
                    ->persistTabInQueryString()
                    ->columnSpan(2)
                    ->tabs([
                        self::storyTab(),
                        self::bodyTab(),
                        self::differentiationTab(),
                        self::entitiesTab(),
                        self::sourcesTab(),
                        self::reportTab(),
                        self::seoTab(),
                        self::distributionTab(),
                    ]),

                /*
                 * The publish gate sits permanently beside the form, not behind
                 * the publish button. An editor should know what is missing
                 * while they work, not at the moment they try to ship.
                 *
                 * Edit only: a record that does not exist yet has nothing to
                 * evaluate.
                 */
                View::make('filament.article.publish-gate')
                    ->columnSpan(1)
                    ->visible(fn ($livewire): bool => $livewire instanceof EditArticle),
            ]);
    }

    private static function storyTab(): Tab
    {
        return Tab::make(__('القصة'))
            ->id('story')
            ->icon(Heroicon::OutlinedNewspaper)
            ->schema([
                TextInput::make('title')
                    ->label(__('العنوان'))
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),

                TextInput::make('subtitle')
                    ->label(__('العنوان الفرعي'))
                    ->maxLength(255)
                    ->columnSpanFull(),

                /*
                 * The slug is an editorial decision, so it is never written while
                 * the editor types. "اقترح" fills it on demand; after publication
                 * changing it silently would break every link already shared.
                 */
                TextInput::make('slug')
                    ->label(__('المسار (slug)'))
                    ->required()
                    ->maxLength(255)
                    ->helperText(__('حروف لاتينية فقط. تغييره بعد النشر يكسر الروابط المنشورة.'))
                    ->rules(['regex:/^[a-z0-9-]+$/'])
                    ->validationMessages(['regex' => __('يُسمح بالحروف اللاتينية الصغيرة والأرقام والشرطة فقط.')])
                    ->extraInputAttributes(['dir' => 'ltr', 'class' => 'masar-ltr'])
                    ->suffixAction(
                        Action::make('suggestSlug')
                            ->label(__('اقترح'))
                            ->icon(Heroicon::OutlinedSparkles)
                            ->action(function (Get $get, Set $set, ?Article $record): void {
                                $title = (string) $get('title');

                                if (blank($title)) {
                                    return;
                                }

                                $set('slug', app(GenerateSlug::class)(
                                    $title,
                                    (string) ($get('locale') ?: config('masar.default_locale')),
                                    Article::class,
                                    $record?->getKey(),
                                ));
                            }),
                    )
                    ->columnSpanFull(),

                Select::make('category_id')
                    ->label(__('القسم'))
                    ->relationship('category', 'slug')
                    ->getOptionLabelFromRecordUsing(fn ($record): string => $record->name ?? $record->slug)
                    ->searchable()
                    ->preload()
                    ->required(),

                Select::make('content_type')
                    ->label(__('نوع المحتوى'))
                    ->options(ContentType::options())
                    ->default(ContentType::News->value)
                    ->required()
                    ->live(),

                Select::make('locale')
                    ->label(__('اللغة'))
                    ->options(fn (): array => collect(config('masar.locales'))
                        ->map(fn (array $l): string => $l['name'])
                        ->all())
                    ->default(config('masar.default_locale'))
                    ->required(),

                /*
                 * Locked once the article is published carrying the label. The
                 * model throws either way; disabling it here is so an editor
                 * reads the reason instead of an exception. A disabled Filament
                 * field is not dehydrated, so the stored value survives the save.
                 */
                Toggle::make('is_sponsored')
                    ->label(__('محتوى مدفوع'))
                    ->live()
                    ->disabled(fn (?Article $record): bool => (bool) $record?->is_sponsored
                        && $record->status === ArticleStatus::Published)
                    ->helperText(fn (?Article $record): string => ((bool) $record?->is_sponsored
                        && $record->status === ArticleStatus::Published)
                        ? __('لا يمكن إزالة الوسم عن مادة منشورة. أعِد المادة إلى المسودة أولًا.')
                        : __('يجب الإفصاح عنه للقارئ.')),

                TextInput::make('sponsor_name')
                    ->label(__('اسم الجهة الراعية'))
                    ->maxLength(255)
                    ->visible(fn (Get $get): bool => (bool) $get('is_sponsored'))
                    ->required(fn (Get $get): bool => (bool) $get('is_sponsored')),

                SpatieMediaLibraryFileUpload::make('hero')
                    ->label(__('صورة الغلاف'))
                    ->collection('hero')
                    ->image()
                    ->imageEditor()
                    ->maxSize((int) config('masar.media.max_upload_kb'))
                    ->acceptedFileTypes(config('masar.media.accepted'))
                    ->rules([new SafeImage])
                    ->helperText(__('مطلوبة للنشر — كل بطاقات العرض والقوائم تعتمد عليها.'))
                    ->columnSpanFull(),

                TextInput::make('hero_alt')
                    ->label(__('النص البديل للغلاف'))
                    ->maxLength(255)
                    ->helperText(__('صِف الصورة لقارئ لا يراها. مطلوب للنشر.'))
                    ->columnSpanFull(),

                TextInput::make('hero_credit')
                    ->label(__('حقوق الصورة'))
                    ->maxLength(255)
                    ->columnSpanFull(),

                /*
                 * The 30-second summary. Limits come from config so the gate and
                 * the form can never disagree about what "enough" means.
                 */
                Repeater::make('summary')
                    ->label(__('ملخص الثلاثين ثانية'))
                    ->simple(
                        TextInput::make('point')
                            ->label(__('نقطة'))
                            ->required()
                            ->maxLength(300),
                    )
                    ->minItems((int) config('masar.publish_gate.min_summary_points'))
                    ->maxItems((int) config('masar.publish_gate.max_summary_points'))
                    ->defaultItems(2)
                    ->reorderable()
                    ->helperText(fn (Get $get): string => sprintf(
                        __('المطلوب من %d إلى %d نقاط. الحالي: %d.'),
                        (int) config('masar.publish_gate.min_summary_points'),
                        (int) config('masar.publish_gate.max_summary_points'),
                        count((array) ($get('summary') ?? [])),
                    ))
                    ->live()
                    ->columnSpanFull(),
            ])
            ->columns(2);
    }

    private static function bodyTab(): Tab
    {
        return Tab::make(__('المتن'))
            ->id('body')
            ->icon(Heroicon::OutlinedBars3BottomRight)
            ->schema([
                BlockBuilder::make('blocks')
                    ->label(__('كتل المحتوى'))
                    ->addActionLabel(__('أضف كتلة'))
                    ->collapsible()
                    ->collapsed()
                    ->cloneable()
                    ->blockNumbers(false)
                    ->blocks(ArticleBlocks::all())
                    ->columnSpanFull(),
            ]);
    }

    private static function differentiationTab(): Tab
    {
        return Tab::make(__('التمايز'))
            ->id('differentiation')
            ->icon(Heroicon::OutlinedLightBulb)
            ->badge(fn (Get $get): ?string => blank($get('why_it_matters')) ? '!' : null)
            ->badgeColor('danger')
            ->schema([
                Textarea::make('what_happened')
                    ->label(__('ما الذي حدث؟'))
                    ->rows(4)
                    ->helperText(__('الواقعة نفسها في فقرة واحدة: ماذا حدث، ومتى، ومن أعلنه.'))
                    ->columnSpanFull(),

                Textarea::make('why_it_matters')
                    ->label(__('لماذا يهم هذا؟'))
                    ->required()
                    ->rows(4)
                    ->helperText(__('ما الذي تغيّر فعليًا، ولمن. هذه هي المسافة بين مسار وبين وكالة أنباء — وهي مطلوبة للنشر.'))
                    ->columnSpanFull(),

                Textarea::make('business_impact')
                    ->label(__('الأثر على الأعمال'))
                    ->rows(4)
                    ->helperText(__('من المتأثر: أي قطاع، أي حجم شركة، وبأي اتجاه.'))
                    ->columnSpanFull(),

                Textarea::make('opportunity')
                    ->label(__('أين الفرصة؟'))
                    ->rows(4)
                    ->helperText(__('خطوة قابلة للتنفيذ لقارئ في موقع القرار. لا نصيحة استثمارية.'))
                    ->columnSpanFull(),

                /*
                 * All four fields are required because the renderer drops any
                 * entry short of them (docs/ENGINEERING.md §5). Making them optional here
                 * would let an editor fill a figure that silently never appears
                 * — worse than refusing it, because the refusal is invisible.
                 */
                Repeater::make('key_numbers')
                    ->label(__('أرقام مفتاحية'))
                    ->schema([
                        TextInput::make('value')
                            ->label(__('القيمة'))
                            ->required()
                            ->extraInputAttributes(['dir' => 'ltr', 'class' => 'masar-ltr']),
                        TextInput::make('label')
                            ->label(__('الوصف'))
                            ->required()
                            ->helperText(__('يجب أن يطابق وحدة القيمة: نسبة مع نسبة، مبلغ مع مبلغ، عدد مع عدد.')),
                        TextInput::make('source')
                            ->label(__('المصدر'))
                            ->required()
                            ->maxLength(120)
                            ->helperText(__('الجهة التي نشرت الرقم. لا يُنشر رقم بلا جهة.')),
                        TextInput::make('as_of')
                            ->label(__('تاريخ الرقم'))
                            ->required()
                            ->placeholder('2026-03')
                            ->rule('regex:/^\d{4}-(0[1-9]|1[0-2])$/')
                            ->extraInputAttributes(['dir' => 'ltr', 'class' => 'masar-ltr'])
                            ->helperText(__('سنة وشهر. رقم بلا تاريخ يقرأه القارئ كأنه اليوم.')),
                    ])
                    ->columns(2)
                    ->maxItems(6)
                    ->defaultItems(0)
                    ->addActionLabel(__('أضف رقمًا'))
                    ->helperText(__('أرقام بصيغة غربية (0-9) دائمًا. كل رقم يحمل مصدرًا وتاريخًا، وإلا لا يظهر للقارئ.'))
                    ->columnSpanFull(),
            ]);
    }

    private static function entitiesTab(): Tab
    {
        return Tab::make(__('الكيانات'))
            ->id('entities')
            ->icon(Heroicon::OutlinedShare)
            ->schema([
                Select::make('topic_ids')
                    ->label(__('المواضيع'))
                    ->multiple()
                    ->searchable()
                    ->preload()
                    ->options(fn (): array => Topic::query()
                        ->with('translations')
                        ->get()
                        ->mapWithKeys(fn ($t): array => [$t->id => $t->name ?? $t->slug])
                        ->all())
                    ->helperText(__('المواضيع تغذّي صفحات SEO وعدّاداتها.'))
                    ->columnSpanFull(),

                ...ArticleEntityFields::selectors(),
            ]);
    }

    private static function sourcesTab(): Tab
    {
        return Tab::make(__('المصادر'))
            ->id('sources')
            ->icon(Heroicon::OutlinedShieldCheck)
            ->badge(fn (Get $get): ?string => ($c = count((array) ($get('sources') ?? []))) > 0 ? (string) $c : null)
            ->schema([
                Repeater::make('sources')
                    ->label(__('المصادر'))
                    ->relationship('sources')
                    ->orderColumn('sort_order')
                    ->addActionLabel(__('أضف مصدرًا'))
                    ->defaultItems(0)
                    ->live()
                    ->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                    ->collapsible()
                    ->schema([
                        TextInput::make('title')
                            ->label(__('العنوان'))
                            ->required()
                            ->columnSpan(2),
                        TextInput::make('url')
                            ->label(__('الرابط'))
                            ->url()
                            ->helperText(__('مطلوب مصدر واحد على الأقل برابط قابل للتحقق.'))
                            ->extraInputAttributes(['dir' => 'ltr', 'class' => 'masar-ltr'])
                            ->columnSpan(2),
                        TextInput::make('publisher')
                            ->label(__('الناشر')),
                        Select::make('source_type')
                            ->label(__('النوع'))
                            ->options([
                                'official_document' => __('وثيقة رسمية'),
                                'press_release' => __('بيان صحفي'),
                                'interview' => __('مقابلة'),
                                'report' => __('تقرير'),
                                'data' => __('بيانات'),
                            ])
                            ->default('official_document')
                            ->required(),
                        DatePicker::make('accessed_at')
                            ->label(__('تاريخ الاطلاع'))
                            ->default(now()),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }

    /**
     * Only for a report, and only because a report is a document.
     *
     * The tab appears when `content_type` is set to report, which is why the
     * content-type field is live: an editor who changes the type mid-edit gets
     * the cover and the file without saving first. The publish gate asks for
     * both — a report page leads with the cover and offers the download, so
     * publishing without them promises a reader something that is not there.
     */
    private static function reportTab(): Tab
    {
        return Tab::make(__('التقرير'))
            ->id('report')
            ->icon(Heroicon::OutlinedDocumentArrowDown)
            ->visible(fn (Get $get): bool => $get('content_type') === ContentType::Report->value)
            ->schema([
                SpatieMediaLibraryFileUpload::make('report_cover')
                    ->label(__('غلاف التقرير'))
                    ->collection('report_cover')
                    ->image()
                    ->imageEditor()
                    ->maxSize((int) config('masar.media.max_upload_kb'))
                    ->acceptedFileTypes(config('masar.media.accepted'))
                    ->rules([new SafeImage])
                    ->helperText(__('بورتريه — قائمة التقارير مبنية على الأغلفة.'))
                    ->columnSpanFull(),

                SpatieMediaLibraryFileUpload::make('report_file')
                    ->label(__('ملف التقرير'))
                    ->collection('report_file')
                    ->maxSize((int) config('masar.media.max_document_kb'))
                    ->acceptedFileTypes(config('masar.media.accepted_document'))
                    ->rules([new SafeDocument])
                    ->helperText(__('PDF فقط. لا يُعاد ترميزه — صدّره تقريرًا للقراءة فقط بلا سكربتات ولا ملفات مضمَّنة.'))
                    ->columnSpanFull(),

                TextInput::make('report_pages')
                    ->label(__('عدد الصفحات'))
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(2000)
                    ->extraInputAttributes(['dir' => 'ltr', 'class' => 'masar-ltr']),

                TextInput::make('report_period')
                    ->label(__('الفترة التي يغطيها'))
                    ->maxLength(80)
                    ->helperText(__('بكلمات هذه النسخة — «الربع الثالث 2026»، «2026».')),
            ])
            ->columns(2);
    }

    /**
     * Gated on ArticlePolicy::seo(). This tab holds the noindex switch, so an
     * ungated version lets anyone who can edit an article remove it from search
     * silently — the change leaves no visible trace on the page. Hidden rather
     * than disabled: Filament does not dehydrate a hidden field, so a writer's
     * save cannot blank meta values it never showed them.
     *
     * On create there is no record to weigh, so the bare permission answers.
     */
    private static function seoTab(): Tab
    {
        return Tab::make('SEO')
            ->id('seo')
            ->icon(Heroicon::OutlinedMagnifyingGlass)
            ->visible(fn (?Article $record): bool => $record === null
                ? auth()->user()?->can('article.seo') === true
                : auth()->user()?->can('seo', $record) === true)
            ->schema([
                TextInput::make('meta_title')
                    ->label(__('عنوان الميتا'))
                    ->maxLength(60)
                    ->live(onBlur: true)
                    ->helperText(fn (Get $get): string => sprintf(
                        __('%d / 60 حرفًا. يُفضّل بين 50 و60.'),
                        mb_strlen((string) ($get('meta_title') ?: $get('title'))),
                    ))
                    ->columnSpanFull(),

                Textarea::make('meta_description')
                    ->label(__('وصف الميتا'))
                    ->rows(3)
                    ->maxLength(160)
                    ->live(onBlur: true)
                    ->helperText(fn (Get $get): string => sprintf(
                        __('%d / 160 حرفًا.'),
                        mb_strlen((string) $get('meta_description')),
                    ))
                    ->columnSpanFull(),

                View::make('filament.article.google-preview')
                    ->viewData([])
                    ->columnSpanFull(),

                TextInput::make('canonical_url')
                    ->label(__('الرابط الأساسي (canonical)'))
                    ->url()
                    ->extraInputAttributes(['dir' => 'ltr', 'class' => 'masar-ltr'])
                    ->columnSpanFull(),

                TextInput::make('og_image_path')
                    ->label(__('صورة المشاركة (OG)'))
                    ->extraInputAttributes(['dir' => 'ltr', 'class' => 'masar-ltr'])
                    ->columnSpanFull(),

                Toggle::make('noindex')
                    ->label(__('منع الأرشفة (noindex)'))
                    ->helperText(__('استخدمه للصفحات المكررة أو المؤقتة فقط.')),
            ]);
    }

    private static function distributionTab(): Tab
    {
        return Tab::make(__('التوزيع'))
            ->id('distribution')
            ->icon(Heroicon::OutlinedMegaphone)
            ->schema([
                Textarea::make('distribution.linkedin')
                    ->label('LinkedIn')
                    ->rows(3)
                    ->maxLength(3000)
                    ->live(onBlur: true)
                    ->helperText(fn (Get $get): string => self::counter($get('distribution.linkedin'), 3000))
                    ->columnSpanFull(),

                Textarea::make('distribution.x')
                    ->label('X')
                    ->rows(2)
                    ->maxLength(280)
                    ->live(onBlur: true)
                    ->helperText(fn (Get $get): string => self::counter($get('distribution.x'), 280))
                    ->columnSpanFull(),

                Textarea::make('distribution.instagram')
                    ->label('Instagram')
                    ->rows(3)
                    ->maxLength(2200)
                    ->live(onBlur: true)
                    ->helperText(fn (Get $get): string => self::counter($get('distribution.instagram'), 2200))
                    ->columnSpanFull(),

                TextInput::make('distribution.newsletter')
                    ->label(__('عنوان النشرة البريدية'))
                    ->maxLength(90)
                    ->live(onBlur: true)
                    ->helperText(fn (Get $get): string => self::counter($get('distribution.newsletter'), 90))
                    ->columnSpanFull(),

                TextInput::make('distribution.push')
                    ->label(__('نص الإشعار'))
                    ->maxLength(120)
                    ->live(onBlur: true)
                    ->helperText(fn (Get $get): string => self::counter($get('distribution.push'), 120))
                    ->columnSpanFull(),
            ]);
    }

    private static function counter(mixed $value, int $limit): string
    {
        return sprintf(__('%d / %d حرفًا.'), mb_strlen((string) $value), $limit);
    }
}
