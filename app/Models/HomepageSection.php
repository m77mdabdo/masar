<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class HomepageSection extends Model
{
    use LogsActivity;

    use HasFactory;

    protected $fillable = [
        'layout_id',
        'type',
        'title',
        'source',
        'config',
        'sort_order',
        'is_visible',
    ];

    protected function casts(): array
    {
        return [
            'title' => 'array',
            'config' => 'array',
            'sort_order' => 'integer',
            'is_visible' => 'boolean',
        ];
    }

    public function layout(): BelongsTo
    {
        return $this->belongsTo(HomepageLayout::class, 'layout_id');
    }

    public function title(?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();
        $titles = $this->title ?? [];

        return $titles[$locale] ?? $titles[config('masar.default_locale', 'ar')] ?? null;
    }

    /**
     * Swapping the front page, or changing a section on it, decides what every
     * reader sees first. It recorded nothing and nobody: the morph map carried
     * a comment saying every activity-logged model must be mapped, and this
     * model was mapped without being logged.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['type', 'source', 'sort_order', 'is_visible', 'config', 'title'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

}
