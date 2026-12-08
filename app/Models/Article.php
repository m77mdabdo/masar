<?php

declare(strict_types=1);

namespace App\Models;

use App\Actions\Articles\EvaluatePublishGate;
use App\Enums\ArticleStatus;
use App\Enums\ContentType;
use App\Enums\TranslationStatus;
use App\Exceptions\DisclosureCannotBeWithdrawn;
use App\Exceptions\IllustrativeMediaRejected;
use App\Models\Concerns\IsDemoContent;
use App\Support\EditionReview;
use App\Support\MediaConversions;
use App\Support\TranslatableContent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media as SpatieMedia;

class Article extends Model implements HasMedia
{
    use HasFactory;
    use InteractsWithMedia;
    use IsDemoContent;
    use LogsActivity;
    use SoftDeletes;

    protected $fillable = [
        'locale',
        'translation_group_id',
        'source_article_id',
        'translation_status',
        'translation_origin',
        'source_hash',
        'translation_error',
        'translation_attempts',
        'translated_at',
        'translation_reviewed_by_id',
        'translation_reviewed_at',
        'category_id',
        'author_id',
        'editor_id',
        'fact_checker_id',
        'scheduled_by_id',
        'status',
        'content_type',
        'title',
        'subtitle',
        'slug',
        'summary',
        'body',
        'what_happened',
        'why_it_matters',
        'business_impact',
        'opportunity',
        'key_numbers',
        'report_pages',
        'report_period',
        'hero_media_id',
        'hero_alt',
        'hero_credit',
        'is_featured',
        'is_sponsored',
        'sponsor_name',
        'meta_title',
        'meta_description',
        'canonical_url',
        'og_image_path',
        'noindex',
        'distribution',
        'published_at',
        'scheduled_for',
        'updated_content_at',
        'fact_checked_at',
        'views_count',
        'gate_failures_count',
    ];

    protected function casts(): array
    {
        return [
            'status' => ArticleStatus::class,
            'content_type' => ContentType::class,
            'summary' => 'array',
            'key_numbers' => 'array',
            'distribution' => 'array',
            'is_featured' => 'boolean',
            'is_sponsored' => 'boolean',
            'noindex' => 'boolean',
            'views_count' => 'integer',
            'report_pages' => 'integer',
            'report_downloads' => 'integer',
            'gate_failures_count' => 'integer',
            'published_at' => 'datetime',
            'scheduled_for' => 'datetime',
            'updated_content_at' => 'datetime',
            'fact_checked_at' => 'datetime',
            'translation_status' => TranslationStatus::class,
            'translation_attempts' => 'integer',
            'translated_at' => 'datetime',
            'translation_reviewed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Every article belongs to a translation group, even a group of one.
        // Without this, the first translation added has nothing to join against.
        static::creating(function (self $article): void {
            $article->translation_group_id ??= (string) Str::uuid();
        });

        // The hero is the image a reader takes as a photograph of the story, so
        // an illustrative one never becomes it. Guarded here rather than only in
        // the admin form, because `hero_media_id` is written by several paths —
        // the media sync action, the library seeder, a future import — and a
        // rule enforced at one entry point is enforced at none.
        static::saving(function (self $article): void {
            if (! $article->isDirty('hero_media_id') || $article->hero_media_id === null) {
                return;
            }

            $illustrative = Media::query()
                ->whereKey($article->hero_media_id)
                ->value('is_illustrative');

            if ((bool) $illustrative) {
                throw IllustrativeMediaRejected::forArticle();
            }
        });

        // Disclosure is one-way. A reader who saw «محتوى مدفوع» on this article
        // cannot be shown a later version without it, and the advertise page
        // says so in as many words — so the sentence is enforced here rather
        // than left as an intention. Guarded on the model because is_sponsored
        // is writable from the form, from a future import and from any action
        // that touches the column.
        //
        // The way back is deliberate and visible: unpublish first, then unmark.
        static::saving(function (self $article): void {
            if (! $article->isDirty('is_sponsored') || $article->is_sponsored) {
                return;
            }

            $wasSponsored = (bool) $article->getOriginal('is_sponsored');
            $status = $article->getOriginal('status');
            $status = $status instanceof ArticleStatus ? $status : ArticleStatus::tryFrom((string) $status);

            if ($wasSponsored && $status === ArticleStatus::Published) {
                throw DisclosureCannotBeWithdrawn::forArticle();
            }
        });

        // The other input to "has a native speaker read this edition?": a
        // published machine-assisted story means the answer is no, whatever
        // the interface register says. Publishing or retiring one changes it,
        // so the memo of that answer goes with the write.
        static::saved(fn () => app(EditionReview::class)->forget());
        static::deleted(fn () => app(EditionReview::class)->forget());
    }

    // ------------------------------------------------------------------
    // Relationships
    // ------------------------------------------------------------------

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'editor_id');
    }

    public function factChecker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'fact_checker_id');
    }

    public function scheduledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'scheduled_by_id');
    }

    /**
     * One hero image, replaced rather than accumulated. `hero_media_id` mirrors
     * this collection so the publish gate and every listing query can ask about
     * the hero with a column read instead of a media lookup.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('hero')
            ->singleFile()
            ->acceptsMimeTypes(config('masar.media.accepted'));

        // Images used inside the body. Separate from `hero` because the hero is
        // one image the gate asks about and these are many the editor places.
        $this->addMediaCollection('inline')
            ->acceptsMimeTypes(config('masar.media.accepted'));

        // Self-hosted video and its poster are two records, not one file the
        // browser has to open before it can show anything: the poster is a real
        // image with real conversions, which is what lets <video preload="none">
        // cost a thumbnail instead of a download.
        $this->addMediaCollection('video')
            ->singleFile()
            ->acceptsMimeTypes(config('masar.media.accepted_video'));

        $this->addMediaCollection('video_poster')
            ->singleFile()
            ->acceptsMimeTypes(config('masar.media.accepted'));

        // A report's cover is a document cover, not a hero: portrait, read at
        // card size on the reports index and at full width on its own page.
        // Separate from `hero` because an article still needs a landscape hero
        // for every card and listing on the site.
        $this->addMediaCollection('report_cover')
            ->singleFile()
            ->acceptsMimeTypes(config('masar.media.accepted'));

        // The report itself. PDF only, and nothing re-encodes it — see
        // App\Rules\SafeDocument for what is and is not checked, and
        // ReportDownloadController for why it is only ever served as an
        // attachment.
        $this->addMediaCollection('report_file')
            ->singleFile()
            ->useDisk((string) config('masar.media.document_disk'))
            ->acceptsMimeTypes(config('masar.media.accepted_document'));
    }

    public function registerMediaConversions(?SpatieMedia $media = null): void
    {
        MediaConversions::register($this, 'hero', 'inline', 'video_poster', 'report_cover');
    }

    public function heroMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'hero_media_id');
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(ArticleBlock::class)->orderBy('sort_order');
    }

    public function sources(): HasMany
    {
        return $this->hasMany(ArticleSource::class)->orderBy('sort_order');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(ArticleRevision::class)->latest('created_at');
    }

    /**
     * What this story got wrong, newest first. Unlike a revision, a reader can
     * see these — above the article when material, at the foot otherwise, and
     * on the public corrections log.
     */
    public function corrections(): HasMany
    {
        return $this->hasMany(Correction::class)->latest('corrected_at');
    }

    public function topics(): BelongsToMany
    {
        return $this->belongsToMany(Topic::class, 'article_topic');
    }

    public function coAuthors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'article_author')
            ->withPivot('role');
    }

    public function related(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'article_related', 'article_id', 'related_article_id')
            ->withPivot('sort_order')
            ->orderBy('article_related.sort_order');
    }

    public function mentions(): MorphMany
    {
        return $this->morphMany(EntityMention::class, 'mentionable');
    }

    /** The version this one was translated from. Null on an original. */
    public function source(): BelongsTo
    {
        return $this->belongsTo(self::class, 'source_article_id');
    }

    public function translationReviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'translation_reviewed_by_id');
    }

    /**
     * Whose media collections hold this story's inline images and video. A
     * photograph or a clip is not language: every edition shows the
     * original's. Blocks keep their media_id across editions, but the media
     * is attached to the original row, so a translation that looked in its
     * own collections lost every inline image and video (2026-10-29).
     */
    public function mediaOwner(): self
    {
        return $this->isTranslation() ? ($this->source ?? $this) : $this;
    }

    public function isTranslation(): bool
    {
        return $this->source_article_id !== null;
    }

    /**
     * True when the source has changed since this translation was made or
     * last reviewed. Computed, never stored: see TranslationStatus.
     */
    public function translationIsOutdated(): bool
    {
        if (! $this->isTranslation() || $this->source === null || $this->source_hash === null) {
            return false;
        }

        return ! hash_equals($this->source_hash, app(TranslatableContent::class)->hash($this->source));
    }

    /**
     * The other language versions of this story. Excludes itself.
     */
    public function translations(): Builder
    {
        return static::query()
            ->where('translation_group_id', $this->translation_group_id)
            ->whereKeyNot($this->getKey());
    }

    // ------------------------------------------------------------------
    // Scopes
    // ------------------------------------------------------------------

    /**
     * Live content only. Status alone is not enough: a scheduled article flipped
     * to `published` with a future `published_at` must stay invisible.
     */
    /**
     * Newest first, with ties broken on the original story's id — the same
     * in every edition — so equal-time stories line up identically across
     * all six (a row's own id ordered them differently per edition).
     */
    public function scopeNewestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('published_at')->orderByRaw('COALESCE(source_article_id, id) DESC');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ArticleStatus::Published)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function scopeForLocale(Builder $query, string $locale): Builder
    {
        return $query->where('locale', $locale);
    }

    // ------------------------------------------------------------------
    // Derived values
    // ------------------------------------------------------------------

    /**
     * Always computed from the body. There is no stored column any more.
     *
     * There was, and it won over this method, so an article edited after
     * publication kept whatever estimate was frozen at publish — on every card
     * and every listing. A computed value cannot drift.
     *
     * Arabic reads slower than English — see config('masar.reading_speed_wpm').
     */
    public function getReadingTimeAttribute(): int
    {
        // Whitespace splitting, not str_word_count: the latter is Latin-centric
        // and returns 0 for Arabic text.
        $text = trim(strip_tags((string) $this->body));
        $words = $text === ''
            ? 0
            : count(preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: []);

        if ($words === 0) {
            return 1;
        }

        $wpm = max(1, (int) config('masar.reading_speed_wpm', 180));

        return max(1, (int) ceil($words / $wpm));
    }

    // ------------------------------------------------------------------
    // Publish gate
    // ------------------------------------------------------------------

    /**
     * Thin delegate so Filament, the model and the Action all read one gate.
     *
     * @return array<int, string> empty means publishable
     */
    public function isPublishable(): array
    {
        return app(EvaluatePublishGate::class)($this);
    }

    /**
     * A report is a document we publish, not a story about one.
     *
     * It reads as the content type it is, which is where every difference
     * follows from: its own page shape, its own index, a cover, a file, and a
     * gate that will not let it publish promising a download it does not have.
     */
    public function isReport(): bool
    {
        return $this->content_type === ContentType::Report;
    }

    /** The file a reader downloads, or null while there is none. */
    public function reportFile(): ?Media
    {
        /** @var Media|null $media */
        $media = $this->getMedia('report_file')->first();

        return $media;
    }

    /** The cover, which the reports index and the report's own page lead with. */
    public function reportCover(): ?Media
    {
        /** @var Media|null $media */
        $media = $this->getMedia('report_cover')->first();

        return $media;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'status', 'title', 'slug', 'category_id', 'author_id', 'editor_id',
                'fact_checker_id', 'published_at', 'scheduled_for', 'fact_checked_at',
                // Promotes a story to the front page and the newsletter, so it
                // is an editorial decision and belongs in the audit log.
                'is_featured',
            ])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
