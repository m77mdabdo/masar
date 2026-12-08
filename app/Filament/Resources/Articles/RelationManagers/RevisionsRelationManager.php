<?php

declare(strict_types=1);

namespace App\Filament\Resources\Articles\RelationManagers;

use App\Actions\Articles\RestoreArticleRevision;
use App\Models\Article;
use App\Models\ArticleRevision;
use App\Support\RevisionDiff;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;

/**
 * What this story said before each edit, and the way back.
 *
 * `CreateArticleRevision` has run before every save since the CMS was built
 * and nothing in the panel could read a snapshot: no resource, no page, no
 * action, no route. The write site's comment said "so a bad edit is
 * recoverable", which was a promise nothing kept.
 *
 * Read-only as a table. The two things an editor can do are look at the diff
 * and restore — a revision is a record of what was, and nothing may edit one.
 */
class RevisionsRelationManager extends RelationManager
{
    protected static string $relationship = 'revisions';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('النسخ السابقة');
    }

    public function form(Schema $schema): Schema
    {
        // Append-only by design: ArticleRevision has no UPDATED_AT and nothing
        // writes to one after it exists.
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('النسخ السابقة'))
            ->description(__('لقطة قبل كل تعديل. الاستعادة تكتب لقطة للحالة الحالية أولًا، ولا تمسّ حالة المادة في مسار التحرير.'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label(__('التاريخ'))
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),

                TextColumn::make('user.name')
                    ->label(__('المحرِّر'))
                    ->placeholder('—'),

                TextColumn::make('change_note')
                    ->label(__('ملاحظة'))
                    ->wrap()
                    ->limit(80)
                    ->placeholder('—'),

                IconColumn::make('differs')
                    ->label(__('يختلف عن الحالي'))
                    ->boolean()
                    ->state(fn (ArticleRevision $record): bool => app(RevisionDiff::class)
                        ->anyChange($record, $this->ownerArticle())),
            ])
            ->headerActions([])
            ->recordActions([
                $this->compareAction(),
                $this->restoreAction(),
            ])
            ->toolbarActions([]);
    }

    /**
     * The diff. Reading the whole article twice is the alternative, which is
     * what made the snapshots useless even once they were listed.
     */
    private function compareAction(): Action
    {
        return Action::make('compare')
            ->label(__('مقارنة'))
            ->icon('heroicon-o-arrows-right-left')
            ->color('gray')
            ->modalHeading(__('مقارنة مع الحالي'))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('إغلاق'))
            // Reading a revision is reading the article: the same permission.
            ->visible(fn (): bool => auth()->user()?->can('view', $this->ownerArticle()) ?? false)
            ->modalContent(fn (ArticleRevision $record) => view('filament.article.revision-diff', [
                'rows' => app(RevisionDiff::class)($record, $this->ownerArticle()),
                'revision' => $record,
            ]));
    }

    private function restoreAction(): Action
    {
        return Action::make('restoreRevision')
            ->label(__('استعادة'))
            ->icon('heroicon-o-arrow-uturn-left')
            ->color('warning')
            ->requiresConfirmation()
            ->modalHeading(__('استعادة هذه النسخة'))
            ->modalDescription(__('سيُستبدل نصّ المادة ومتنها ومصادرها بما في هذه النسخة. تُسجَّل لقطة للحالة الحالية أولًا، وحالة المادة في مسار التحرير لا تتغيّر.'))
            // Restoring is editing, so it is ArticlePolicy::update — which also
            // means a writer cannot restore a story past editorial review.
            ->visible(fn (): bool => auth()->user()?->can('update', $this->ownerArticle()) ?? false)
            ->action(function (ArticleRevision $record): void {
                try {
                    app(RestoreArticleRevision::class)($record, $this->ownerArticle(), auth()->user());
                } catch (AuthorizationException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();

                    return;
                }

                Notification::make()->success()->title(__('استُعيدت النسخة.'))->send();

                // The form beside this table is now stale in every field the
                // restore touched.
                redirect(request()->header('Referer') ?? '');
            });
    }

    private function ownerArticle(): Article
    {
        /** @var Article $article */
        $article = $this->getOwnerRecord();

        return $article;
    }

    public static function canViewForRecord($ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->can('article.view') ?? false;
    }
}
