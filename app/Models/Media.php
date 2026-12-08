<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ArticleStatus;
use App\Exceptions\IllustrativeMediaRejected;
use App\Models\Concerns\IsDemoContent;
use Illuminate\Database\Eloquent\Builder;
use Spatie\MediaLibrary\MediaCollections\Models\Media as BaseMedia;

/**
 * Our media record.
 *
 * Extends Spatie's so `is_illustrative` is a first-class, queryable property
 * rather than a key inside `custom_properties` — the difference matters because
 * the restriction is enforced by a query in the article hero picker, and you
 * cannot reliably filter a JSON key across the row set.
 */
class Media extends BaseMedia
{
    use IsDemoContent;

    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'is_illustrative' => 'boolean',
        ]);
    }

    /**
     * An illustrative image may not belong to editorial content at all.
     *
     * Enforced on the record rather than only at the pickers, because there are
     * several ways a media row acquires an owner — an upload, the library
     * seeder, a future import — and a guard on one of them is a guard on none.
     */
    protected static function booted(): void
    {
        static::saving(function (self $media): void {
            if ($media->is_illustrative && $media->model_type === 'article') {
                throw IllustrativeMediaRejected::forArticle();
            }
        });
    }

    /**
     * Images that may stand in for reality: a real photograph of a real thing.
     *
     * @param  Builder<self>  $query
     */
    public function scopeReportage(Builder $query): void
    {
        $query->where('is_illustrative', false);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeIllustrative(Builder $query): void
    {
        $query->where('is_illustrative', true);
    }

    /**
     * Is the thing this image illustrates in front of readers right now?
     *
     * Asked by MediaPolicy before allowing a retire: removing an image from a
     * published article or a live issue leaves a hole on a page, and nothing
     * else in the panel would say why.
     *
     * Only the owners that can be published are named. An image owned by a
     * company, a person or a homepage layout has no published state of its
     * own — the layout's backdrop is page furniture, and the entity pages
     * render whether or not it has a picture.
     */
    public function belongsToPublishedContent(): bool
    {
        $owner = $this->model;

        if ($owner instanceof Article) {
            return $owner->status === ArticleStatus::Published;
        }

        if ($owner instanceof Issue) {
            return (bool) $owner->is_published;
        }

        return false;
    }
}
