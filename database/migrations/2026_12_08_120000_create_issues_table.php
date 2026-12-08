<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * An issue was a featured topic wearing a magazine's clothes.
 *
 * `/issues/{slug}` resolved a `Topic` with `is_featured`, took the newest
 * article as the cover, and grouped the rest by category as "chapters". It
 * filled and it read correctly, which is why it survived — but nothing could
 * carry an issue number, a date, a cover of its own or an editor's letter, the
 * order was whatever "newest first" produced, and an article joined an issue
 * only by being tagged with the right topic.
 *
 * Three tables, and each shape is a decision:
 *
 * - `issues` holds what is true of the issue in every edition: its number, its
 *   slug, when it was published, and its cover.
 * - `issue_translations` holds its words. An issue is structured data by the
 *   rule in docs/ENGINEERING.md §4, not editorial content: issue 3 is issue 3
 *   in every edition and only its title and letter change, so one record with
 *   translation rows keeps it a single node in the graph.
 * - `issue_story` links an issue to a *story*, by `translation_group_id`
 *   rather than by `article_id`. Articles are one row per locale, so a pivot on
 *   the row would have to list all six, and an editor adding an issue in Arabic
 *   would silently build an issue that is empty in English. The group is the
 *   story; each edition renders its own row of it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('issues', function (Blueprint $table): void {
            $table->id();

            // The number on the cover. Unique because two issue 3s is a
            // numbering mistake, not a state to render.
            $table->unsignedSmallInteger('number')->unique();
            $table->string('slug')->unique();

            // Null until it is published, like an article's published_at. The
            // public pages read this, so a dated-but-unpublished issue cannot
            // leak by being given a future date and forgotten.
            $table->timestamp('published_at')->nullable();
            $table->boolean('is_published')->default(false);
            $table->boolean('is_demo')->default(false);
            $table->timestamps();

            $table->index(['is_published', 'published_at']);
        });

        Schema::create('issue_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('issue_id')->constrained()->cascadeOnDelete();
            $table->string('locale', 10);

            // `name`, not `title`: HasTranslations reads `name` for
            // displayName(), which every entity listing on the site uses.
            $table->string('name');
            $table->text('description')->nullable();

            // The editor's letter. The one thing an issue has that no
            // collection of articles can carry: why these stories, together,
            // now.
            $table->text('editor_note')->nullable();

            $table->unique(['issue_id', 'locale']);
        });

        Schema::create('issue_story', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('issue_id')->constrained()->cascadeOnDelete();

            // The story, not the row: see the note above.
            $table->uuid('translation_group_id');

            // The editor's order, and the section of the issue it sits in.
            // Chapters are free text per issue rather than an entity: a
            // magazine's sections are named for the issue they are in.
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('chapter', 120)->nullable();
            $table->boolean('is_cover')->default(false);
            $table->boolean('is_demo')->default(false);

            $table->unique(['issue_id', 'translation_group_id']);
            $table->index(['issue_id', 'sort_order']);
            $table->index('translation_group_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('issue_story');
        Schema::dropIfExists('issue_translations');
        Schema::dropIfExists('issues');
    }
};
