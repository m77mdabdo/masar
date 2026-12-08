<?php

declare(strict_types=1);

namespace App\Filament\Resources\Articles\Pages;

use App\Actions\Articles\CreateArticleRevision;
use App\Actions\Articles\EvaluatePublishGate;
use App\Actions\Articles\SyncArticleBlocks;
use App\Actions\Articles\SyncArticleEntities;
use App\Actions\Articles\SyncArticleHeroMedia;
use App\Actions\Articles\SyncArticleTopics;
use App\Actions\Articles\UpdateGateFailuresCount;
use App\Filament\Resources\Articles\ArticleResource;
use App\Filament\Resources\Articles\Support\ArticleTransitionActions;
use App\Filament\Resources\Articles\Support\CorrectionActions;
use App\Filament\Resources\Articles\Support\GateTabMap;
use App\Filament\Resources\Articles\Support\TranslationActions;
use App\Models\Article;
use App\Support\Locales;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditArticle extends EditRecord
{
    protected static string $resource = ArticleResource::class;

    /**
     * Entity tagging and topics are collected by the form but written by their
     * Actions, so they are lifted out of the payload before Filament saves and
     * replayed afterwards.
     *
     * @var array<string, mixed>
     */
    private array $deferred = [];

    public function getHeaderActions(): array
    {
        return [
            ...ArticleTransitionActions::for($this->getRecord()),
            ...TranslationActions::for($this->getRecord()),
            ...CorrectionActions::for($this->getRecord()),
            DeleteAction::make()->label(__('حذف')),
        ];
    }

    /**
     * Which edition this is, and how its other editions stand. One record, so
     * the outdated check may load the source's blocks here; a list may not.
     */
    public function getSubheading(): ?string
    {
        /** @var Article $article */
        $article = $this->getRecord();
        $name = fn (Article $a): string => Locales::name($a->locale);
        $state = fn (Article $a): string => trim(($a->translation_status?->label() ?? '')
            .($a->translationIsOutdated() ? ' · '.__('admin.translation.outdated') : ''), ' ·');

        if ($article->isTranslation()) {
            return __('admin.translation.subheading_translation', [
                'language' => $name($article),
                'source' => $article->source ? $name($article->source) : '—',
                'state' => $state($article),
            ]);
        }

        $versions = Article::query()->with('source.blocks')
            ->where('translation_group_id', $article->translation_group_id)
            ->whereKeyNot($article->getKey())->get();

        return $versions->isEmpty() ? null : __('admin.translation.subheading_original', [
            'versions' => $versions->map(fn (Article $v): string => $name($v).' ('.$state($v).')')->implode(__('، ')),
        ]);
    }

    /**
     * The gate panel lives beside the form, not behind the publish button.
     */
    public function getFooterWidgets(): array
    {
        return [];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Article $article */
        $article = $this->getRecord();

        // The Builder wants an array; `blocks` is a relation. Lifted in on fill
        // and written back by its Action on save — without this the body tab
        // loads empty and silently discards whatever an editor types into it.
        $data['blocks'] = SyncArticleBlocks::toFormState($article);

        $data['topic_ids'] = $article->topics()->pluck('topics.id')->all();
        $data['entities'] = [];

        foreach ($article->mentions()->get() as $mention) {
            $data['entities'][$mention->entity_type][] = [
                'id' => (int) $mention->entity_id,
                'role' => $mention->role?->value,
                'prominence' => (int) $mention->prominence,
            ];
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->deferred = [
            'topic_ids' => $data['topic_ids'] ?? [],
            'entities' => $data['entities'] ?? [],
            'blocks' => $data['blocks'] ?? [],
        ];

        unset($data['topic_ids'], $data['entities'], $data['blocks']);

        return $data;
    }

    protected function beforeSave(): void
    {
        /*
         * A snapshot before every meaningful update.
         *
         * "So a bad edit is recoverable" is what this said, and it was not
         * true: nothing in the panel can read a revision, view one or restore
         * one. The snapshot is real and is worth keeping — it is the only
         * record of what a story said before an edit — but the recovery it
         * describes is a job, not a fact, and it is in docs/DEFERRED.md with
         * what building it needs.
         *
         * Skipped when nothing editorial changed: there was no dirty check, so
         * opening a story and pressing save wrote a full JSON copy of it plus
         * two queries, and the table grew without bound on no-op saves.
         */
        app(CreateArticleRevision::class)->ifChanged($this->getRecord(), auth()->user());
    }

    protected function afterSave(): void
    {
        /** @var Article $article */
        $article = $this->getRecord();

        app(SyncArticleHeroMedia::class)($article);
        app(SyncArticleBlocks::class)($article, $this->deferred['blocks'] ?? []);

        app(SyncArticleEntities::class)($article, self::flattenEntities($this->deferred['entities'] ?? []));
        app(SyncArticleTopics::class)($article, array_map('intval', $this->deferred['topic_ids'] ?? []));

        $article->forceFill(['updated_content_at' => now()])->save();

        // Summary, sources and hero all live on this form, so every save can
        // change the gate result.
        app(UpdateGateFailuresCount::class)($article);
    }

    /**
     * Turn the per-kind repeater state into the flat list SyncArticleEntities wants.
     *
     * @param  array<string, array<int, array{id?: mixed, role?: mixed, prominence?: mixed}>>  $entities
     * @return array<int, array<string, mixed>>
     */
    public static function flattenEntities(array $entities): array
    {
        $rows = [];

        foreach ($entities as $type => $items) {
            foreach ((array) $items as $item) {
                if (blank($item['id'] ?? null)) {
                    continue;
                }

                $rows[] = [
                    'type' => $type,
                    'id' => (int) $item['id'],
                    'role' => $item['role'] ?? null,
                    'prominence' => (int) ($item['prominence'] ?? 0),
                ];
            }
        }

        return $rows;
    }

    /**
     * Gate failures, each paired with the tab that fixes it.
     *
     * @return array<int, array{message: string, tab: string, tab_label: string}>
     */
    public function gateFailures(): array
    {
        return GateTabMap::decorate(
            app(EvaluatePublishGate::class)->detailed($this->getRecord()),
        );
    }

    public function focusGateTab(string $tab): void
    {
        $this->redirect(
            ArticleResource::getUrl('edit', ['record' => $this->getRecord(), 'tab' => $tab]),
        );
    }
}
