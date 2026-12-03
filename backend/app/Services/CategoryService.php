<?php

namespace App\Services;

use App\Models\Category;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CategoryService
{
    /**
     * Create a new category.
     */
    public function create(
        array $data,
        ?string $userId = null
    ): Category {
        return DB::transaction(function () use ($data, $userId) {
            $this->validateParent(
                $data['parent_id'] ?? null
            );

            $categoryData = $this->extractCategoryData($data);

            $categoryData['slug'] = $this->buildSlug(
                $data,
                null
            );

            if ($userId !== null) {
                $categoryData['user_id'] ??= $userId;
            }

            $categoryData = $this->handleImage($categoryData);

            $category = Category::create($categoryData);

            $this->syncTranslations(
                $category,
                $data['translations'] ?? []
            );

            return $category->load([
                'translations',
                'parent',
            ]);
        });
    }

    /**
     * Update an existing category.
     */
    public function update(
        Category $category,
        array $data
    ): Category {
        return DB::transaction(function () use ($category, $data) {
            $this->validateParent(
                $data['parent_id'] ?? null,
                $category
            );

            $categoryData = $this->extractCategoryData($data);

            $categoryData['slug'] = $this->buildSlug(
                $data,
                $category
            );

            /*
            |--------------------------------------------------------------------------
            | Image
            |--------------------------------------------------------------------------
            */

            $removeImage = $this->toBoolean(
                $data['remove_image'] ?? false
            );

            $oldImage = $category->image;

            $hasNewImage =
                isset($data['image']) &&
                $data['image'] instanceof UploadedFile;

            if ($hasNewImage) {
                $categoryData['image'] = $data['image']->store(
                    'categories',
                    'public'
                );
            } elseif ($removeImage) {
                $categoryData['image'] = null;
            } else {
                unset($categoryData['image']);
            }

            /*
            |--------------------------------------------------------------------------
            | Update category
            |--------------------------------------------------------------------------
            */

            $category->update($categoryData);

            /*
            |--------------------------------------------------------------------------
            | Sync translations
            |--------------------------------------------------------------------------
            */

            $this->syncTranslations(
                $category,
                $data['translations'] ?? []
            );

            /*
            |--------------------------------------------------------------------------
            | Delete old image
            |--------------------------------------------------------------------------
            */

            if ($oldImage && ($removeImage || $hasNewImage)) {
                $this->deleteImage($oldImage);
            }

            return $category
                ->refresh()
                ->load([
                    'translations',
                    'parent',
                ]);
        });
    }

    /**
     * Soft delete a category.
     */
    public function delete(Category $category): void
    {
        $category->delete();
    }

    /**
     * Restore a soft-deleted category.
     */
    public function restore(Category $category): Category
    {
        if (! $category->trashed()) {
            return $category;
        }

        $category->restore();

        return $category->refresh();
    }

    /**
     * Permanently delete a category.
     */
    public function forceDelete(Category $category): void
    {
        DB::transaction(function () use ($category) {
            $image = $category->image;

            /*
            |--------------------------------------------------------------------------
            | Delete translations first
            |--------------------------------------------------------------------------
            |
            | category_translations has cascadeOnDelete(), so deleting the
            | category will remove its translations automatically.
            |
            */

            $category->forceDelete();

            if ($image) {
                $this->deleteImage($image);
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Translations
    |--------------------------------------------------------------------------
    */

    /**
     * Upsert translations for all provided locales.
     *
     * Accepts: ['en' => ['name' => '...', 'description' => '...'], 'ar' => [...]]
     */
    protected function syncTranslations(
        Category $category,
        array $translations
    ): void {
        foreach ($translations as $locale => $fields) {
            $name = trim($fields['name'] ?? '');

            // Skip locales with no name provided
            if ($name === '') {
                continue;
            }

            $category->translations()->updateOrCreate(
                ['locale' => $locale],
                [
                    'name' => $name,
                    'description' => isset($fields['description']) && $fields['description'] !== ''
                        ? $fields['description']
                        : null,
                ]
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Category Data
    |--------------------------------------------------------------------------
    */

    /**
     * Extract fields that belong to the categories table.
     */
    protected function extractCategoryData(array $data): array
    {
        return array_intersect_key(
            $data,
            array_flip([
                'slug',
                'image',
                'is_active',
                'parent_id',
                'user_id',
            ])
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Image Handling
    |--------------------------------------------------------------------------
    */

    /**
     * Store a new category image.
     */
    protected function handleImage(array $data): array
    {
        if (
            ! isset($data['image']) ||
            ! $data['image'] instanceof UploadedFile
        ) {
            unset($data['image']);

            return $data;
        }

        $data['image'] = $data['image']->store(
            'categories',
            'public'
        );

        return $data;
    }

    /**
     * Delete a category image.
     */
    protected function deleteImage(?string $path): void
    {
        if (! $path) {
            return;
        }

        $path = ltrim($path, '/');

        if (Str::startsWith($path, 'storage/')) {
            $path = Str::after($path, 'storage/');
        }

        $disk = Storage::disk('public');

        if ($disk->exists($path)) {
            $disk->delete($path);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Boolean
    |--------------------------------------------------------------------------
    */

    /**
     * Normalize a boolean value.
     */
    protected function toBoolean(mixed $value): bool
    {
        return filter_var(
            $value,
            FILTER_VALIDATE_BOOLEAN
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Slug
    |--------------------------------------------------------------------------
    */

    /**
     * Build a unique slug.
     *
     * Uses an explicit slug if provided, otherwise falls back to the first
     * non-empty translation name (EN preferred, then any other locale).
     */
    protected function buildSlug(
        array $data,
        ?Category $category = null
    ): string {
        if (! empty($data['slug'])) {
            $slug = Str::slug($data['slug']);
        } else {
            $name = $this->resolveNameForSlug($data);
            $slug = Str::slug($name);
        }

        /*
        |--------------------------------------------------------------------------
        | Arabic / non-Latin fallback
        |--------------------------------------------------------------------------
        |
        | Str::slug() can produce an empty string when the name contains
        | characters that cannot be transliterated.
        |
        */

        if ($slug === '') {
            $slug = 'category-'.Str::lower(
                Str::random(8)
            );
        }

        $original = $slug;
        $counter = 1;

        while (
            Category::query()
                ->where('slug', $slug)
                ->when(
                    $category,
                    fn ($query) => $query->where(
                        'id',
                        '!=',
                        $category->getKey()
                    )
                )
                ->exists()
        ) {
            $slug = "{$original}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    /**
     * Pick the best name to base the slug on.
     *
     * Priority: EN > first other locale > empty string.
     */
    protected function resolveNameForSlug(array $data): string
    {
        $translations = $data['translations'] ?? [];

        // Prefer English
        if (! empty($translations['en']['name'])) {
            return $translations['en']['name'];
        }

        // Fall back to any locale that has a name
        foreach ($translations as $fields) {
            if (! empty($fields['name'])) {
                return $fields['name'];
            }
        }

        return '';
    }

    /*
    |--------------------------------------------------------------------------
    | Parent Validation
    |--------------------------------------------------------------------------
    */

    /**
     * Validate the selected parent category.
     */
    protected function validateParent(
        ?string $parentId,
        ?Category $category = null
    ): void {
        if (! $parentId) {
            return;
        }

        $parent = Category::query()
            ->whereKey($parentId)
            ->whereNull('deleted_at')
            ->first();

        if (! $parent) {
            throw ValidationException::withMessages([
                'parent_id' => __(
                    'The selected parent category is invalid.'
                ),
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Self-parent
        |--------------------------------------------------------------------------
        */

        if (
            $category &&
            $parent->is($category)
        ) {
            throw ValidationException::withMessages([
                'parent_id' => __(
                    'A category cannot be its own parent.'
                ),
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Descendant-parent
        |--------------------------------------------------------------------------
        */

        if (
            $category &&
            $this->isDescendantOf(
                $parent,
                $category
            )
        ) {
            throw ValidationException::withMessages([
                'parent_id' => __(
                    'A category cannot have one of its descendants as its parent.'
                ),
            ]);
        }
    }

    /**
     * Determine whether a category is a descendant of an ancestor.
     */
    protected function isDescendantOf(
        Category $category,
        Category $ancestor
    ): bool {
        $visited = [];

        while ($category->parent_id !== null) {
            $categoryId = (string) $category->getKey();

            /*
            |--------------------------------------------------------------------------
            | Prevent infinite loops
            |--------------------------------------------------------------------------
            */

            if (isset($visited[$categoryId])) {
                return false;
            }

            $visited[$categoryId] = true;

            /*
            |--------------------------------------------------------------------------
            | Check ancestor
            |--------------------------------------------------------------------------
            */

            if (
                (string) $category->parent_id ===
                (string) $ancestor->getKey()
            ) {
                return true;
            }

            /*
            |--------------------------------------------------------------------------
            | Move to parent
            |--------------------------------------------------------------------------
            */

            $category = Category::query()
                ->whereKey($category->parent_id)
                ->first();

            if (! $category) {
                break;
            }
        }

        return false;
    }
}
