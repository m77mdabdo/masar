<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\IsDemoContent;
use App\Support\MediaConversions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media as SpatieMedia;

/**
 * A numbered issue: a cover, a date, an editor's letter and an ordered set of
 * stories grouped into chapters.
 *
 * Structured data, not editorial content (docs/ENGINEERING.md §4): issue 3 is
 * issue 3 in every edition, and only its words change, so it keeps one row and
 * many translation rows.
 *
 * Its stories are joined by `translation_group_id` — the story rather than the
 * row — so an issue built in Arabic is the same issue in English, carrying
 * whichever editions of each story exist.
 */
class Issue extends Model implements HasMedia
{
    use HasFactory;
    use HasTranslations;
    use InteractsWithMedia;
    use IsDemoContent;
    use LogsActivity;

    protected $fillable = [
        'number',
        'slug',
        'published_at',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'published_at' => 'datetime',
            'is_published' => 'boolean',
        ];
    }

    /**
     * The cover. A real image belonging to the issue, which is the difference
     * between an issue and a list of articles: the old page borrowed the
     * newest story's hero and called it a cover.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('cover')
            ->singleFile()
            ->acceptsMimeTypes(config('masar.media.accepted'));
    }

    public function registerMediaConversions(?SpatieMedia $media = null): void
    {
        MediaConversions::register($this, 'cover');
    }

    public function cover(): ?Media
    {
        /** @var Media|null $media */
        $media = $this->getMedia('cover')->first();

        return $media;
    }

    /** The editor's ordering of the issue, chapters included. */
    public function stories(): HasMany
    {
        return $this->hasMany(IssueStory::class)->orderBy('sort_order');
    }

    /**
     * Published, and published by now. `is_published` is the editor's switch
     * and `published_at` is the date on the cover; a future date on a
     * published issue is a schedule, not a live page.
     */
    public function scopeLive(Builder $query): Builder
    {
        return $query->where('is_published', true)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    /**
     * Which stories are in an issue, and in what order, decides what a reader
     * sees on the front of a magazine. It recorded nothing and nobody.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['number', 'slug', 'is_published', 'published_at'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
