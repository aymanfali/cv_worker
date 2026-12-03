<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PostResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'category_id' => $this->category_id,
            'title' => $this->title,
            'slug' => $this->slug,
            'excerpt' => $this->excerpt,
            'content' => $this->content,
            'reading_time' => $this->reading_time,
            'meta_title' => $this->meta_title,
            'meta_description' => $this->meta_description,
            'featured_image' => $this->featured_image,
            'featured_image_url' => $this->featured_image_url,
            'status' => $this->status?->value ?? $this->status,
            'is_featured' => (bool) $this->is_featured,
            'allow_comments' => (bool) $this->allow_comments,
            'published_at' => $this->published_at?->toISOString(),
            'scheduled_at' => $this->scheduled_at,
            'views_count' => (int) $this->views_count,
            'likes_count' => (int) $this->likes_count,
            'dislikes_count' => (int) $this->dislikes_count,
            'comments_count' => (int) $this->comments_count,
            'reactions_count' => (int) ($this->reactions_count ?? 0),
            'author' => new UserResource($this->whenLoaded('author')),
            'category' => new CategoryResource($this->whenLoaded('category')),
            'translations' => $this->whenLoaded('translations', function () {
                return $this->translations->map(fn ($t) => [
                    'locale' => $t->locale,
                    'title' => $t->title,
                    'slug' => $t->slug,
                    'excerpt' => $t->excerpt,
                    'content' => $t->content,
                    'reading_time' => $t->reading_time,
                    'meta_title' => $t->meta_title,
                    'meta_description' => $t->meta_description,
                ]);
            }),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
