<?php

declare(strict_types=1);

namespace App\Filament\Resources\Articles\Support;

use App\Actions\Articles\RecordCorrection;
use App\Enums\ArticleStatus;
use App\Exceptions\CorrectionNotAllowed;
use App\Models\Article;
use App\Models\Correction;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Recording a correction, from the article it corrects.
 *
 * The point of the button is that an editor does not record a correction by
 * retyping the body text. They fix the text in the form like any other edit,
 * and this writes what the story said, what it says now and why — as a row a
 * reader can see, on the article and on the public log.
 */
final class CorrectionActions
{
    /** @return array<int, Action> */
    public static function for(Article $article): array
    {
        return [self::record($article)];
    }

    private static function record(Article $article): Action
    {
        return Action::make('recordCorrection')
            ->label(__('تسجيل تصحيح'))
            ->icon('heroicon-o-pencil-square')
            ->color('warning')
            // The modal says what recording one does and what this story has
            // already been corrected on, so an editor does not write the same
            // correction twice.
            ->modalDescription(fn (): string => __('يظهر هذا التصحيح للقارئ على المادة وفي سجل التصحيحات العام. لا يمكن حذفه من اللوحة.')
                .' '.self::existing($article))
            // Published only, and its own permission: a correction is a public
            // statement that we got something wrong.
            ->visible(fn (): bool => $article->status === ArticleStatus::Published
                && (auth()->user()?->can('correct', $article) ?? false))
            ->schema([
                Toggle::make('is_material')
                    ->label(__('خطأ جوهري'))
                    ->helperText(__('الخطأ الجوهري يظهر فوق المادة؛ غيره يظهر في أسفلها.'))
                    ->default(false),

                Textarea::make('previous_text')
                    ->label(__('ما كان مكتوبًا'))
                    ->helperText(__('يُنشر هذا النصّ للقارئ كما هو. انسخ الجملة الخاطئة كما كانت منشورة.'))
                    ->required()
                    ->rows(3),

                Textarea::make('corrected_text')
                    ->label(__('ما صار مكتوبًا'))
                    ->required()
                    ->rows(3),

                Textarea::make('reason')
                    ->label(__('سبب التصحيح'))
                    ->helperText(__('يظهر للقارئ أيضًا. اشرح الخطأ باختصار بلا تبرير.'))
                    ->rows(2),
            ])
            ->action(function (array $data) use ($article): void {
                try {
                    app(RecordCorrection::class)(
                        $article,
                        auth()->user(),
                        (string) $data['previous_text'],
                        (string) $data['corrected_text'],
                        $data['reason'] ?? null,
                        (bool) ($data['is_material'] ?? false),
                    );
                } catch (CorrectionNotAllowed|AuthorizationException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();

                    return;
                }

                Notification::make()->success()->title(__('سُجّل التصحيح وظهر على المادة.'))->send();
            });
    }

    /** What this story has already been corrected on, and when. */
    private static function existing(Article $article): string
    {
        $dates = $article->corrections()->get()
            ->map(fn (Correction $c): string => $c->corrected_at->format('Y-m-d'));

        return $dates->isEmpty()
            ? __('لا تصحيحات على هذه المادة.')
            : __('التصحيحات المسجَّلة على هذه المادة: :dates', ['dates' => $dates->implode(__('، '))]);
    }
}
