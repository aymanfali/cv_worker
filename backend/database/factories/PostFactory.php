<?php

namespace Database\Factories;

use App\Enums\PostStatus;
use App\Models\Category;
use App\Models\Post;
use App\Models\PostTranslation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    protected $model = Post::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'category_id' => Category::factory(),
            'featured_image' => null,
            'status' => PostStatus::PUBLISHED,
            'published_at' => now()->subDay(),
            'is_featured' => false,
            'allow_comments' => true,
            'views_count' => 0,
            'likes_count' => 0,
            'dislikes_count' => 0,
            'comments_count' => 0,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Post $post) {
            if ($post->translations()->count() === 0) {
                $title = $this->faker->sentence(4);
                PostTranslation::create([
                    'post_id' => $post->id,
                    'locale' => 'en',
                    'title' => $title,
                    'slug' => str($title)->slug().'-'.strtolower(str()->random(6)),
                    'excerpt' => $this->faker->paragraph(),
                    'content' => $this->faker->paragraphs(3, true),
                    'reading_time' => 3,
                ]);
            }
        });
    }

    public function draft(): static
    {
        return $this->state([
            'status' => PostStatus::DRAFT,
            'published_at' => null,
        ]);
    }

    public function scheduled(\DateTimeInterface|string|null $date = null): static
    {
        return $this->state([
            'status' => PostStatus::SCHEDULED,
            'published_at' => $date ?? now()->addDays(2),
        ]);
    }
}
