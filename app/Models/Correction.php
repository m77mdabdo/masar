<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * One correction to one published story.
 *
 * Written only by App\Actions\Articles\RecordCorrection — a correction an
 * editor can type straight into the table is a correction that can be edited
 * away, which defeats the point of keeping it outside the body text.
 */
class Correction extends Model
{
    use HasFactory;
    use LogsActivity;

    /**
     * No fillable fields. Mass assignment is how a correction would acquire a
     * different date or a different author than the one that wrote it; the
     * action sets every column explicitly.
     *
     * @var array<int, string>
     */
    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'is_material' => 'boolean',
            'corrected_at' => 'datetime',
        ];
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function corrector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'corrected_by');
    }

    /*
     * No `material` scope. The article page needs both halves of the set and
     * loads it once, so the split happens in the view over one collection
     * rather than in two queries — and a scope with no caller is the orphan
     * this project keeps finding (docs/DEFERRED.md, "Orphaned policy methods").
     */

    /**
     * A correction is a trust record, so who wrote one and when is itself
     * part of the record. Nothing may rewrite one, but the attempt is worth
     * seeing.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['article_id', 'is_material', 'previous_text', 'corrected_text', 'reason', 'corrected_by'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
