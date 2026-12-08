<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Four indexes the listings actually need.
 *
 * `opportunities` had one composite and it led on `potential` — an *optional*
 * filter and the lowest-cardinality column on the table, three values — so the
 * query every page runs (locale + status, ordered by published_at) could not
 * use it and filesorted instead. `articles` has had (locale, status,
 * published_at) since it was created; this is the same rule, applied to the
 * other table that paginates.
 *
 * The three counter columns are ordered on with no other predicate:
 * ComposeHomepage ranks the companies rail by `mentions_count`, and the
 * article, author and search pages all order topics by `articles_count`
 * without filtering on `is_featured`, which is what the existing
 * (is_featured, articles_count) index leads on — so none of them could use it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('opportunities', function (Blueprint $table): void {
            $table->index(['locale', 'status', 'published_at'], 'opportunities_locale_status_published_idx');
        });

        Schema::table('companies', function (Blueprint $table): void {
            $table->index('mentions_count', 'companies_mentions_count_idx');
        });

        Schema::table('people', function (Blueprint $table): void {
            $table->index('mentions_count', 'people_mentions_count_idx');
        });

        Schema::table('topics', function (Blueprint $table): void {
            $table->index('articles_count', 'topics_articles_count_idx');
        });
    }

    public function down(): void
    {
        Schema::table('opportunities', function (Blueprint $table): void {
            $table->dropIndex('opportunities_locale_status_published_idx');
        });

        Schema::table('companies', function (Blueprint $table): void {
            $table->dropIndex('companies_mentions_count_idx');
        });

        Schema::table('people', function (Blueprint $table): void {
            $table->dropIndex('people_mentions_count_idx');
        });

        Schema::table('topics', function (Blueprint $table): void {
            $table->dropIndex('topics_articles_count_idx');
        });
    }
};
