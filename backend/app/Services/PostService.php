<?php

namespace App\Services;

use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\PostTranslation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PostService
{
    public function __construct(private readonly RichContentService $richContent) {}

    /**
     * Create a new post.
     */
    public function create(
        array $data,
        string|int $userId
    ): Post {
        return DB::transaction(function () use ($data, $userId) {
            $postData = $this->extractPostData($data);

            /*
            |--------------------------------------------------------------------------
            | Author
            |--------------------------------------------------------------------------
            */

            $postData['user_id'] = $userId;

            /*
            |--------------------------------------------------------------------------
            | Image
            |--------------------------------------------------------------------------
            */

            $postData = $this->handleImage($postData);

            /*
            |--------------------------------------------------------------------------
            | Publishing
            |--------------------------------------------------------------------------
            */

            [$resolvedStatus, $resolvedPublishedAt] = $this->resolveStatusAndPublishedAt(
                $data['status'],
                $data['published_at'] ?? null
            );

            $postData['status'] = $resolvedStatus;
            $postData['published_at'] = $resolvedPublishedAt;

            /*
            |--------------------------------------------------------------------------
            | Create Post
            |--------------------------------------------------------------------------
            */

            $post = Post::create($postData);

            /*
            |--------------------------------------------------------------------------
            | Sync Translations
            |--------------------------------------------------------------------------
            */

            $this->syncTranslations(
                $post,
                $data['translations'] ?? []
            );

            return $post->load([
                'translations',
                'author',
                'category',
            ]);
        });
    }

    /**
     * Update an existing post.
     */
    public function update(
        Post $post,
        array $data
    ): Post {
        return DB::transaction(function () use ($post, $data) {
            $postData = $this->extractPostData($data);

            /*
            |--------------------------------------------------------------------------
            | Image
            |--------------------------------------------------------------------------
            */

            $removeImage = $this->toBoolean(
                $data['remove_featured_image'] ?? false
            );

            $oldImage = $post->featured_image;

            $hasNewImage =
                isset($data['featured_image']) &&
                $data['featured_image'] instanceof UploadedFile;

            if ($hasNewImage) {
                $postData['featured_image'] =
                    $data['featured_image']->store(
                        'posts',
                        'public'
                    );
            } elseif ($removeImage) {
                $postData['featured_image'] = null;
            } else {
                unset($postData['featured_image']);
            }

            /*
            |--------------------------------------------------------------------------
            | Publishing
            |--------------------------------------------------------------------------
            */

            [$resolvedStatus, $resolvedPublishedAt] = $this->resolveStatusAndPublishedAt(
                $data['status'],
                $data['published_at'] ?? null,
                $post
            );

            $postData['status'] = $resolvedStatus;
            $postData['published_at'] = $resolvedPublishedAt;

            /*
            |--------------------------------------------------------------------------
            | Update Post
            |--------------------------------------------------------------------------
            */

            $post->update($postData);

            /*
            |--------------------------------------------------------------------------
            | Sync Translations
            |--------------------------------------------------------------------------
            */

            $this->syncTranslations(
                $post,
                $data['translations'] ?? []
            );

            /*
            |--------------------------------------------------------------------------
            | Delete Old Image
            |--------------------------------------------------------------------------
            */

            if (
                $oldImage &&
                ($removeImage || $hasNewImage)
            ) {
                $this->deleteImage($oldImage);
            }

            return $post
                ->refresh()
                ->load([
                    'translations',
                    'author',
                    'category',
                ]);
        });
    }

    /**
     * Soft delete a post.
     */
    public function delete(Post $post): void
    {
        $post->delete();
    }

    /**
     * Restore a soft-deleted post.
     */
    public function restore(Post $post): Post
    {
        if (! $post->trashed()) {
            return $post;
        }

        $post->restore();

        return $post->refresh();
    }

    /**
     * Permanently delete a post.
     */
    public function forceDelete(Post $post): void
    {
        DB::transaction(function () use ($post) {
            $image = $post->featured_image;

            /*
            |--------------------------------------------------------------------------
            | Delete post
            |--------------------------------------------------------------------------
            |
            | post_translations has cascadeOnDelete(), so deleting the
            | post will remove its translations automatically.
            |
            */

            $post->forceDelete();

            /*
            |--------------------------------------------------------------------------
            | Delete Image
            |--------------------------------------------------------------------------
            */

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
     * Accepts:
     *
     * [
     *     'en' => [
     *         'title' => '...',
     *         'slug' => '...',
     *         'excerpt' => '...',
     *         'content' => '...',
     *     ],
     *
     *     'ar' => [
     *         'title' => '...',
     *         'slug' => '...',
     *         'excerpt' => '...',
     *         'content' => '...',
     *     ],
     * ]
     */
    protected function syncTranslations(
        Post $post,
        array $translations
    ): void {
        foreach ($translations as $locale => $fields) {
            $title = trim($fields['title'] ?? '');
            $content = $this->richContent->sanitize(trim($fields['content'] ?? ''));

            /*
            |--------------------------------------------------------------------------
            | Skip incomplete translations
            |--------------------------------------------------------------------------
            */

            if ($title === '' || $content === '') {
                continue;
            }

            $existingTranslation = $post
                ->translations()
                ->where('locale', $locale)
                ->first();

            $slug = $this->buildSlug(
                $fields['slug'] ?? null,
                $title,
                $locale,
                $existingTranslation
            );

            $post->translations()->updateOrCreate(
                [
                    'locale' => $locale,
                ],
                [
                    'title' => $title,

                    'slug' => $slug,

                    'excerpt' => $this->nullableValue(
                        $fields['excerpt'] ?? null
                    ),

                    'content' => $content,

                    'reading_time' => $this->calculateReadingTime(
                        $content
                    ),

                    'meta_title' => $this->nullableValue(
                        $fields['meta_title'] ?? null
                    ),

                    'meta_description' => $this->nullableValue(
                        $fields['meta_description'] ?? null
                    ),
                ]
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Post Data
    |--------------------------------------------------------------------------
    */

    /**
     * Extract fields that belong to the posts table.
     */
    protected function extractPostData(array $data): array
    {
        return array_intersect_key(
            $data,
            array_flip([
                'category_id',
                'featured_image',
                'status',
                'is_featured',
                'allow_comments',
            ])
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Publishing
    |--------------------------------------------------------------------------
    */

    /**
     * Resolve the status and publication date.
     *
     * @return array{0: string, 1: mixed}
     */
    protected function resolveStatusAndPublishedAt(
        string|PostStatus $status,
        mixed $publishedAt = null,
        ?Post $post = null
    ): array {
        /*
        |--------------------------------------------------------------------------
        | Normalize Enum
        |--------------------------------------------------------------------------
        */

        $statusValue = $status instanceof PostStatus
            ? $status->value
            : $status;

        /*
        |--------------------------------------------------------------------------
        | Draft
        |--------------------------------------------------------------------------
        */

        if ($statusValue === PostStatus::DRAFT->value) {
            return [PostStatus::DRAFT->value, null];
        }

        /*
        |--------------------------------------------------------------------------
        | Archived
        |--------------------------------------------------------------------------
        */

        if ($statusValue === PostStatus::ARCHIVED->value) {
            $existingDate = $post?->getRawOriginal('published_at');

            return [PostStatus::ARCHIVED->value, $existingDate ?? $publishedAt];
        }

        /*
        |--------------------------------------------------------------------------
        | Published / Scheduled
        |--------------------------------------------------------------------------
        */

        $targetDate = null;

        if (! empty($publishedAt)) {
            $targetDate = Carbon::parse($publishedAt);
        } elseif ($post?->getRawOriginal('published_at')) {
            $targetDate = Carbon::parse($post->getRawOriginal('published_at'));
        } else {
            $targetDate = now();
        }

        if ($targetDate->isFuture()) {
            return [PostStatus::SCHEDULED->value, $targetDate];
        }

        return [PostStatus::PUBLISHED->value, $targetDate];
    }

    /*
    |--------------------------------------------------------------------------
    | Reading Time
    |--------------------------------------------------------------------------
    */

    /**
     * Calculate reading time in minutes.
     *
     * Uses a Unicode-aware word split for Arabic and English.
     */
    protected function calculateReadingTime(
        string $content
    ): int {
        $plainText = trim(
            strip_tags($content)
        );

        if ($plainText === '') {
            return 1;
        }

        $words = preg_split(
            '/[\s\p{P}]+/u',
            $plainText,
            -1,
            PREG_SPLIT_NO_EMPTY
        );

        $wordCount = count($words);

        return max(
            1,
            (int) ceil($wordCount / 200)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Slug
    |--------------------------------------------------------------------------
    */

    /**
     * Build a unique slug for a locale.
     */
    protected function buildSlug(
        ?string $customSlug,
        string $title,
        string $locale,
        ?PostTranslation $translation = null
    ): string {
        $source = ! empty($customSlug)
            ? $customSlug
            : $title;

        $slug = Str::slug($source);

        /*
        |--------------------------------------------------------------------------
        | Arabic / Non-Latin Fallback
        |--------------------------------------------------------------------------
        */

        if ($slug === '') {
            $slug = 'post-'.Str::lower(
                Str::random(8)
            );
        }

        $original = $slug;
        $counter = 1;

        while (
            PostTranslation::query()
                ->where('locale', $locale)
                ->where('slug', $slug)
                ->when(
                    $translation,
                    fn ($query) => $query->where(
                        'id',
                        '!=',
                        $translation->getKey()
                    )
                )
                ->exists()
        ) {
            $slug = "{$original}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    /*
    |--------------------------------------------------------------------------
    | Image Handling
    |--------------------------------------------------------------------------
    */

    /**
     * Store a new featured image.
     */
    protected function handleImage(array $data): array
    {
        if (
            ! isset($data['featured_image']) ||
            ! $data['featured_image'] instanceof UploadedFile
        ) {
            unset($data['featured_image']);

            return $data;
        }

        $data['featured_image'] =
            $data['featured_image']->store(
                'posts',
                'public'
            );

        return $data;
    }

    /**
     * Delete a featured image.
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
    | Helpers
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

    /**
     * Convert empty strings to null.
     */
    protected function nullableValue(
        mixed $value
    ): mixed {
        if (is_string($value)) {
            $value = trim($value);
        }

        return $value === ''
            ? null
            : $value;
    }
}
