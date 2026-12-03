<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Category extends Model
{
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    /*
    | Primary Key
    */

    public $incrementing = false;

    protected $keyType = 'string';

    /*
    | Mass Assignment
    */

    protected $fillable = [
        'user_id',
        'slug',
        'image',
        'is_active',
        'parent_id',
    ];

    /*
    | Casts
    */

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /*
    | Appended Attributes
    */

    protected $appends = [
        'name',
        'description',
        'image_url',
        'parent_name',
    ];

    /*
    | Relationships
    */

    public function translations(): HasMany
    {
        return $this->hasMany(
            CategoryTranslation::class
        );
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(
            self::class,
            'parent_id'
        );
    }

    public function children(): HasMany
    {
        return $this->hasMany(
            self::class,
            'parent_id'
        );
    }

    /*
    | Accessors
    */

    public function getNameAttribute(): ?string
    {
        return $this->translatedName();
    }

    public function getDescriptionAttribute(): ?string
    {
        return $this->translatedDescription();
    }

    public function getImageUrlAttribute(): ?string
    {
        if (! $this->image) {
            return null;
        }

        return Storage::disk('public')->url(
            $this->image
        );
    }

    public function getParentNameAttribute(): string
    {
        return $this->parent?->translatedName()
            ?? __('frontend.app.main_category');
    }

    /*
    | Translation Helpers
    */

    public function translation(?string $locale = null): ?CategoryTranslation
    {
        $locale ??= app()->getLocale();

        return $this->translations
            ->firstWhere('locale', $locale)
            ?? $this->translations->first();
    }

    public function translatedName(?string $locale = null): ?string
    {
        return $this->translation($locale)?->name;
    }

    public function translatedDescription(?string $locale = null): ?string
    {
        return $this->translation($locale)?->description;
    }
}
