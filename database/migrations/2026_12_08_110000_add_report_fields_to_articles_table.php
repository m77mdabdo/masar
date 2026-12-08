<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * A report is a document, and the article row was carrying it as a story.
 *
 * `content_type = report` existed and eight published rows used it, but the
 * only thing that changed was a label: the same template, no cover, no file, no
 * page count, nothing to download. The homepage section called "Special
 * Reports" rendered reports as articles, which is honest and is not the product
 * a report should be.
 *
 * Three columns on `articles` rather than a `report_details` table, and the
 * deciding reason is translation: every edition is its own article row, so
 * `report_period` is per-edition for free — «الربع الثالث 2026» and "Q3 2026"
 * are the same field on two rows. A detail table would have needed its own
 * translation story to say that, for three columns used by one content type.
 *
 * The cover and the file itself are media-library collections on the article
 * (`report_cover`, `report_file`), because they want conversions, alt text and
 * credits like every other file here.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table): void {
            // Nullable, not defaulted: "we have not said" and "zero pages" are
            // different answers, and the page prints the figure only when there
            // is one.
            $table->unsignedSmallInteger('report_pages')->nullable()->after('key_numbers');

            // What the report covers, in this edition's words — a quarter, a
            // year, a season. Not a date range: a report titled for the third
            // quarter is not the same claim as one dated 1 July to 30 September.
            $table->string('report_period', 80)->nullable()->after('report_pages');

            $table->unsignedInteger('report_downloads')->default(0)->after('report_period');
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table): void {
            $table->dropColumn(['report_pages', 'report_period', 'report_downloads']);
        });
    }
};
