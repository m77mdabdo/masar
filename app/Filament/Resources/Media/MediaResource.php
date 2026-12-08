<?php

declare(strict_types=1);

namespace App\Filament\Resources\Media;

use App\Filament\Resources\Media\Pages\EditMedia;
use App\Filament\Resources\Media\Pages\ListMedia;
use App\Models\Article;
use App\Models\Issue;
use App\Models\Media;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * The media library: browse what we hold, fix a credit, retire an image.
 *
 * `media.manage` was held by four roles and checked nowhere, because there was
 * no surface for it to gate — the role editor offered a checkbox that granted
 * no capability. The permission was removed rather than left as a promise, and
 * comes back here with something behind it.
 *
 * What it is not: an uploader. An image arrives attached to the thing it
 * illustrates, and a media row with no owner is a file nothing renders. Nor
 * does it replace the bytes under a record, which would change every rendition
 * and every page using it — that is an upload on the owning record.
 */
class MediaResource extends Resource
{
    protected static ?string $model = Media::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static ?int $navigationSort = 6;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('المحتوى');
    }

    public static function getModelLabel(): string
    {
        return __('ملف وسائط');
    }

    public static function getPluralModelLabel(): string
    {
        return __('مكتبة الوسائط');
    }

    public static function getNavigationLabel(): string
    {
        return __('مكتبة الوسائط');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('ما يُنشر مع الصورة'))
                ->description(__('النص البديل والاعتماد يظهران للقارئ. الملف نفسه لا يُستبدل من هنا.'))
                ->schema([
                    Textarea::make('custom_properties.alt')
                        ->label(__('النص البديل'))
                        ->rows(2)
                        ->maxLength(255)
                        ->helperText(__('يصف ما في الصورة لمن لا يراها. لا يسمّي مدينة أو جهة لم نتحقّق منها.'))
                        ->columnSpanFull(),

                    TextInput::make('custom_properties.caption')
                        ->label(__('التعليق'))
                        ->maxLength(255)
                        ->columnSpanFull(),

                    TextInput::make('custom_properties.credit')
                        ->label(__('الاعتماد'))
                        ->maxLength(255)
                        ->helperText(__('المصوّر والمصدر. كل صورة تُنسب على صفحة المادة.')),

                    TextInput::make('custom_properties.copyright')
                        ->label(__('حقوق النشر'))
                        ->maxLength(255),

                    TextInput::make('custom_properties.source')
                        ->label(__('المصدر'))
                        ->maxLength(255)
                        ->extraInputAttributes(['dir' => 'ltr', 'class' => 'masar-ltr']),

                    TextInput::make('custom_properties.focal')
                        ->label(__('نقطة التركيز'))
                        ->maxLength(32)
                        ->helperText(__('مثل «50% 40%» — أين يبقى موضوع الصورة عند القصّ.'))
                        ->extraInputAttributes(['dir' => 'ltr', 'class' => 'masar-ltr']),
                ])
                ->columns(2),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('model'))
            ->defaultSort('id', 'desc')
            ->columns([
                ImageColumn::make('preview')
                    ->label(__('الصورة'))
                    ->state(fn (Media $record): ?string => $record->hasGeneratedConversion('thumb')
                        ? $record->getUrl('thumb')
                        : null)
                    ->height(44),

                TextColumn::make('name')->label(__('الاسم'))->searchable()->limit(40)->wrap(),

                TextColumn::make('collection_name')->label(__('المجموعة'))->badge()->color('gray'),

                TextColumn::make('owner')
                    ->label(__('مرتبط بـ'))
                    ->state(fn (Media $record): string => self::owner($record))
                    ->wrap()
                    ->limit(60),

                // The operational column. An image with no alt text is one a
                // reader using a screen reader cannot see at all, and the
                // publish gate only asks about an article's hero.
                IconColumn::make('has_alt')
                    ->label(__('نص بديل'))
                    ->boolean()
                    ->state(fn (Media $record): bool => filled($record->getCustomProperty('alt'))),

                IconColumn::make('has_credit')
                    ->label(__('اعتماد'))
                    ->boolean()
                    ->state(fn (Media $record): bool => filled($record->getCustomProperty('credit'))),

                IconColumn::make('is_illustrative')->label(__('تعبيرية'))->boolean(),

                TextColumn::make('size')
                    ->label(__('الحجم'))
                    ->formatStateUsing(fn (int $state): string => number_format($state / 1024).' KB')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('collection_name')
                    ->label(__('المجموعة'))
                    ->options(fn (): array => Media::query()
                        ->distinct()
                        ->orderBy('collection_name')
                        ->pluck('collection_name', 'collection_name')
                        ->all()),

                Filter::make('missing_alt')
                    ->label(__('بلا نص بديل'))
                    ->query(fn (Builder $query): Builder => $query->where(
                        fn (Builder $q) => $q->whereNull('custom_properties->alt')
                            ->orWhere('custom_properties->alt', ''),
                    )),

                Filter::make('missing_credit')
                    ->label(__('بلا اعتماد'))
                    ->query(fn (Builder $query): Builder => $query->where(
                        fn (Builder $q) => $q->whereNull('custom_properties->credit')
                            ->orWhere('custom_properties->credit', ''),
                    )),
            ])
            ->recordActions([
                EditAction::make()->label(__('تحرير')),
                // Authorised by MediaPolicy::delete(), which refuses while the
                // thing this image illustrates is published.
                DeleteAction::make()->label(__('سحب')),
            ]);
    }

    /**
     * What this image illustrates, in words an editor can act on. The morph
     * alias alone ("article", "issue") does not say which one.
     */
    private static function owner(Media $media): string
    {
        $owner = $media->model;

        return match (true) {
            $owner instanceof Article => __('مادة').' — '.$owner->title,
            $owner instanceof Issue => __('عدد').' — '.($owner->name ?? '#'.$owner->number),
            $owner === null => __('غير مرتبط'),
            default => class_basename($owner).' — '.($owner->name ?? '#'.$owner->getKey()),
        };
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMedia::route('/'),
            'edit' => EditMedia::route('/{record}/edit'),
        ];
    }
}
