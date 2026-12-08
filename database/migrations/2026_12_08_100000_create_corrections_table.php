<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * A correction is a record, not a sentence inside the body text.
 *
 * The corrections page promised a correction line carrying the old wording,
 * the new wording and the date, and a prominent placement for a material
 * error. Nothing stored any of it: a correction lived in the prose of the
 * article, which makes it invisible to a reader who read the piece before the
 * correction was made, invisible to anyone comparing versions, and invisible
 * to any list of what the publication has got wrong. That list is the part
 * that makes the rest credible.
 *
 * One row per correction per article row. Every edition is its own article
 * row, so a factual error corrected in Arabic is corrected again on each
 * translation — which is already true of the body text that carried it, so
 * this introduces no asymmetry the content model did not already have.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('corrections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();

            // Material: an error that changed what the story told a reader —
            // a number that leads to a decision, a quote attributed to
            // somebody who did not say it. It sits above the article rather
            // than at the foot of it.
            $table->boolean('is_material')->default(false);

            $table->text('previous_text');
            $table->text('corrected_text');
            $table->text('reason')->nullable();

            // Who corrected it. Kept after the account is gone: the record of
            // what we got wrong does not depend on the corrector still working
            // here.
            $table->foreignId('corrected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('corrected_at');
            $table->timestamps();

            // The article page reads its own, newest first; the public log
            // reads every edition's, newest first.
            $table->index(['article_id', 'corrected_at']);
            $table->index('corrected_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('corrections');
    }
};
