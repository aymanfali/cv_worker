<?php

namespace App\Models;

use App\Enums\PostStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class Post extends Model
{
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    /*
    |--------------------------------------------------------------------------
    | Primary Key
    |--------------------------------------------------------------------------
    */

    public $incrementing = false;

    protected $keyType = 'string';

    /*
    |--------------------------------------------------------------------------
    | Mass Assignment
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'user_id',
        'category_id',
        'featured_image',
        'status',
        'is_featured',
        'allow_comments',
        'published_at',
        'views_count',
        'likes_count',
        'dislikes_count',
        'comments_count',
    ];

    /*
    |--------------------------------------------------------------------------
    | Casts
    |--------------------------------------------------------------------------
    */

    protected $casts = [
        'status' => PostStatus::class,
        'is_featured' => 'boolean',
        'allow_comments' => 'boolean',
        'published_at' => 'datetime',
        'views_count' => 'integer',
        'likes_count' => 'integer',
        'dislikes_count' => 'integer',
        'comments_count' => 'integer',
    ];

    /*
    |--------------------------------------------------------------------------
    | Appended Attributes
    |--------------------------------------------------------------------------
    */

    protected $appends = [
        'title',
        'slug',
        'excerpt',
        'content',
        'reading_time',
        'meta_title',
        'meta_description',
        'featured_image_url',
        'scheduled_at',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function translations(): HasMany
    {
        return $this->hasMany(PostTranslation::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(PostReaction::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors
    |--------------------------------------------------------------------------
    */

    public function getTitleAttribute(): ?string
    {
        return $this->translatedTitle();
    }

    public function getSlugAttribute(): ?string
    {
        return $this->translatedSlug();
    }

    public function getExcerptAttribute(): ?string
    {
        return $this->translatedExcerpt();
    }

    public function getContentAttribute(): ?string
    {
        return $this->translatedContent();
    }

    public function getReadingTimeAttribute(): ?int
    {
        return $this->translatedReadingTime();
    }

    public function getMetaTitleAttribute(): ?string
    {
        return $this->translation()?->meta_title;
    }

    public function getMetaDescriptionAttribute(): ?string
    {
        return $this->translation()?->meta_description;
    }

    public function getFeaturedImageUrlAttribute(): ?string
    {
        if (! $this->featured_image) {
            return null;
        }

        return Storage::disk('public')->url(
            $this->featured_image
        );
    }

    public function getScheduledAtAttribute(): ?string
    {
        $rawPublishedAt = $this->getRawOriginal('published_at');

        if (! $rawPublishedAt) {
            return null;
        }

        $date = Carbon::parse($rawPublishedAt);

        if ($this->status === PostStatus::SCHEDULED || $date->isFuture()) {
            return $date->toISOString();
        }

        return null;
    }

    public function getPublishedAtAttribute($value): mixed
    {
        if (! $value) {
            return null;
        }

        $date = $this->castAttribute('published_at', $value);

        if ($this->status === PostStatus::SCHEDULED || ($date && $date->isFuture())) {
            return null;
        }

        return $date;
    }

    /*
    |--------------------------------------------------------------------------
    | Translation Helpers
    |--------------------------------------------------------------------------
    */

    public function translation(?string $locale = null): ?PostTranslation
    {
        $locale ??= app()->getLocale();

        return $this->translations
            ->firstWhere('locale', $locale)
            ?? $this->translations->first();
    }

    public function translatedTitle(?string $locale = null): ?string
    {
        return $this->translation($locale)?->title;
    }

    public function translatedSlug(?string $locale = null): ?string
    {
        return $this->translation($locale)?->slug;
    }

    public function translatedExcerpt(?string $locale = null): ?string
    {
        return $this->translation($locale)?->excerpt;
    }

    public function translatedContent(?string $locale = null): ?string
    {
        return $this->translation($locale)?->content;
    }

    public function translatedReadingTime(?string $locale = null): ?int
    {
        return $this->translation($locale)?->reading_time;
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    public function isPublished(): bool
    {
        if ($this->status === PostStatus::SCHEDULED) {
            return false;
        }

        if ($this->status === PostStatus::PUBLISHED) {
            $rawPublishedAt = $this->getRawOriginal('published_at');

            return ! $rawPublishedAt || Carbon::parse($rawPublishedAt)->isPast() || Carbon::parse($rawPublishedAt)->isCurrentMinute();
        }

        return false;
    }

    public function isScheduled(): bool
    {
        if ($this->status === PostStatus::SCHEDULED) {
            return true;
        }

        if ($this->status === PostStatus::PUBLISHED) {
            $rawPublishedAt = $this->getRawOriginal('published_at');

            return $rawPublishedAt ? Carbon::parse($rawPublishedAt)->isFuture() : false;
        }

        return false;
    }

    public function isDraft(): bool
    {
        return $this->status === PostStatus::DRAFT;
    }
}
