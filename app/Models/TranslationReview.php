<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TranslationReviewStatus;
use App\Support\EditionReview;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TranslationReview extends Model
{
    use HasFactory;

    /**
     * This register is one of the two inputs to "has a native speaker read
     * this edition?", and that answer is memoised for the request. Approving a
     * file changes it, so a memo taken before the approval has to go with the
     * write — otherwise the page whose whole job is to disclose the state of
     * the review keeps reporting the state it happened to read first.
     */
    protected static function booted(): void
    {
        static::saved(fn () => app(EditionReview::class)->forget());
        static::deleted(fn () => app(EditionReview::class)->forget());
    }

    protected $fillable = [
        'locale',
        'path',
        'content_hash',
        'total_strings',
        'reviewed_strings',
        'pending_strings',
        'status',
        'reviewer_id',
        'reviewed_at',
        'invalidated_at',
        'file_modified_at',
        'publication_status',
        'publication_approved_by',
        'publication_basis',
        'publication_hash',
        'publication_approved_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => TranslationReviewStatus::class,
            'total_strings' => 'integer',
            'reviewed_strings' => 'integer',
            'pending_strings' => 'integer',
            'reviewed_at' => 'datetime',
            'invalidated_at' => 'datetime',
            'file_modified_at' => 'datetime',
            'publication_approved_at' => 'datetime',
        ];
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
