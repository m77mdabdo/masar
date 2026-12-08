<?php

declare(strict_types=1);

namespace App\Filament\Resources\Issues;

use App\Filament\Resources\Issues\Pages\CreateIssue;
use App\Filament\Resources\Issues\Pages\EditIssue;
use App\Filament\Resources\Issues\Pages\ListIssues;
use App\Filament\Support\TranslationsField;
use App\Models\Article;
use App\Models\Issue;
use App\Rules\SafeImage;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use UnitEnum;

/**
 * Issues: the number, the cover, the letter, and the stories in order.
 *
 * The stories repeater stores `translation_group_id`, not an article id, and
 * the picker lists the source edition's titles. An editor builds the issue
 * once and every edition renders it with its own rows — picking per locale
 * would mean building the same issue six times and getting it wrong five.
 */
class IssueResource extends Resource
{
    protected static ?string $model = Issue::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?int $navigationSort = 5;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('المحتوى');
    }

    public static function getModelLabel(): string
    {
        return __('عدد');
    }

    public static function getPluralModelLabel(): string
    {
        return __('الأعداد');
    }

    public static function getNavigationLabel(): string
    {
        return __('الأعداد');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('العدد'))
                ->schema([
                    TextInput::make('number')
                        ->label(__('الرقم'))
                        ->numeric()
                        ->required()
                        ->minValue(1)
                        ->unique(ignoreRecord: true)
                        ->extraInputAttributes(['dir' => 'ltr', 'class' => 'masar-ltr']),

                    TextInput::make('slug')
                        ->label(__('المسار'))
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->rules(['regex:/^[a-z0-9-]+$/'])
                        ->extraInputAttributes(['dir' => 'ltr', 'class' => 'masar-ltr']),

                    DateTimePicker::make('published_at')
                        ->label(__('تاريخ الإصدار'))
                        ->seconds(false)
                        ->helperText(__('العدد لا يظهر للقارئ قبل هذا التاريخ، حتى لو كان منشورًا.')),

                    Toggle::make('is_published')
                        ->label(__('منشور'))
                        ->helperText(__('يحتاج تاريخ إصدار قد حلّ.')),

                    SpatieMediaLibraryFileUpload::make('cover')
                        ->label(__('الغلاف'))
                        ->collection('cover')
                        ->image()
                        ->imageEditor()
                        ->maxSize((int) config('masar.media.max_upload_kb'))
                        ->acceptedFileTypes(config('masar.media.accepted'))
                        ->rules([new SafeImage])
                        ->helperText(__('بورتريه — غلاف العدد، لا صورة مادة.'))
                        ->columnSpanFull(),
                ])
                ->columns(2),

            Section::make(__('الكلمات'))
                ->schema([
                    TranslationsField::make([
                        TextInput::make('name')->label(__('العنوان'))->required(),
                        Textarea::make('description')->label(__('الوصف'))->rows(2),
                        Textarea::make('editor_note')
                            ->label(__('رسالة التحرير'))
                            ->rows(5)
                            ->helperText(__('لماذا هذه القصص، مجتمعةً، الآن.')),
                    ]),
                ]),

            Section::make(__('القصص'))
                ->description(__('الترتيب هو ترتيب العدد. القصة تُختار مرة واحدة وتظهر في كل نسخة بموادها.'))
                ->schema([
                    Repeater::make('stories')
                        ->label('')
                        ->relationship('stories')
                        ->orderColumn('sort_order')
                        ->addActionLabel(__('أضف قصة'))
                        ->defaultItems(0)
                        ->collapsible()
                        ->itemLabel(fn (array $state): ?string => self::storyTitles()[$state['translation_group_id'] ?? ''] ?? null)
                        ->schema([
                            Select::make('translation_group_id')
                                ->label(__('القصة'))
                                ->options(fn (): array => self::storyTitles())
                                ->searchable()
                                ->required()
                                ->distinct()
                                ->columnSpan(2),

                            TextInput::make('chapter')
                                ->label(__('الباب'))
                                ->maxLength(120)
                                ->helperText(__('اسم القسم داخل هذا العدد. اتركه فارغًا ليظهر تحت «في هذا العدد».')),

                            Toggle::make('is_cover')
                                ->label(__('قصة الغلاف'))
                                ->helperText(__('واحدة فقط لكل عدد.')),
                        ])
                        ->columns(2)
                        ->columnSpanFull(),
                ]),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('translations')->withCount('stories'))
            ->defaultSort('number', 'desc')
            ->columns([
                TextColumn::make('number')->label(__('الرقم'))->numeric()->sortable(),
                TextColumn::make('name')
                    ->label(__('العنوان'))
                    ->getStateUsing(fn (Issue $record): ?string => $record->name)
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereHas(
                        'translations',
                        fn (Builder $t) => $t->where('name', 'like', "%{$search}%"),
                    )),
                TextColumn::make('stories_count')->label(__('القصص'))->numeric(),
                TextColumn::make('published_at')->label(__('تاريخ الإصدار'))->dateTime('Y-m-d')->sortable(),
                IconColumn::make('is_published')->label(__('منشور'))->boolean(),
            ])
            ->recordActions([
                EditAction::make()->label(__('تحرير')),
                // Authorised by IssuePolicy::delete(), which refuses a
                // published issue: readers have linked to it.
                DeleteAction::make()->label(__('حذف')),
            ]);
    }

    /**
     * Stories to choose from, by their source edition's title.
     *
     * Grouped, not per-locale: one row per `translation_group_id`. Capped at
     * the newest 300 — a select is not a search index, and an issue is built
     * from recent work.
     *
     * @return array<string, string>
     */
    private static function storyTitles(): array
    {
        /** @var Collection<int, Article> $articles */
        $articles = Article::query()
            ->where('locale', config('masar.default_locale', 'ar'))
            ->orderByDesc('published_at')
            ->limit(300)
            ->get(['translation_group_id', 'title', 'published_at']);

        return $articles
            ->mapWithKeys(fn (Article $article): array => [
                (string) $article->translation_group_id => $article->title
                    .($article->published_at ? ' — '.$article->published_at->format('Y-m-d') : ''),
            ])
            ->all();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListIssues::route('/'),
            'create' => CreateIssue::route('/create'),
            'edit' => EditIssue::route('/{record}/edit'),
        ];
    }
}
