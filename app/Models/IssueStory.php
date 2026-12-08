<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\IsDemoContent;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One story's place in one issue: its order, its chapter, and whether it is the
 * cover story.
 *
 * It points at a `translation_group_id`, not an article. Articles are one row
 * per locale, so a pivot on the row would have to list all six and an issue
 * built in Arabic would be empty in English. The group is the story; each
 * edition renders its own row of it, and a story with no row in this edition
 * is simply absent — the same fallback policy as every other listing.
 */
class IssueStory extends Model
{
    use HasFactory;
    use IsDemoContent;

    protected $table = 'issue_story';

    public $timestamps = false;

    protected $fillable = [
        'issue_id',
        'translation_group_id',
        'sort_order',
        'chapter',
        'is_cover',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_cover' => 'boolean',
        ];
    }

    public function issue(): BelongsTo
    {
        return $this->belongsTo(Issue::class);
    }
}
