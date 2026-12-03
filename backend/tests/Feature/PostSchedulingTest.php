<?php

namespace Tests\Feature;

use App\Enums\PostStatus;
use App\Models\User;
use App\Services\PostService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostSchedulingTest extends TestCase
{
    use RefreshDatabase;

    protected PostService $postService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->postService = app(PostService::class);
    }

    public function test_creating_post_with_future_date_sets_status_to_scheduled(): void
    {
        $user = User::factory()->create();

        $futureDate = now()->addDays(5)->format('Y-m-d H:i:s');

        $post = $this->postService->create([
            'status' => 'published',
            'published_at' => $futureDate,
            'translations' => [
                'en' => [
                    'title' => 'Scheduled Post',
                    'content' => 'Content of scheduled post',
                ],
            ],
        ], $user->id);

        $this->assertEquals(PostStatus::SCHEDULED, $post->status);
        $this->assertTrue($post->isScheduled());
        $this->assertFalse($post->isPublished());
        $this->assertNotNull($post->scheduled_at);
        $this->assertNull($post->published_at);
    }

    public function test_creating_post_with_past_date_sets_status_to_published(): void
    {
        $user = User::factory()->create();

        $pastDate = now()->subDays(2)->format('Y-m-d H:i:s');

        $post = $this->postService->create([
            'status' => 'published',
            'published_at' => $pastDate,
            'translations' => [
                'en' => [
                    'title' => 'Published Post',
                    'content' => 'Content of published post',
                ],
            ],
        ], $user->id);

        $this->assertEquals(PostStatus::PUBLISHED, $post->status);
        $this->assertTrue($post->isPublished());
        $this->assertFalse($post->isScheduled());
        $this->assertNull($post->scheduled_at);
        $this->assertNotNull($post->published_at);
    }

    public function test_updating_post_from_scheduled_to_published_when_date_changed_to_past(): void
    {
        $user = User::factory()->create();

        $futureDate = now()->addDays(5)->format('Y-m-d H:i:s');

        $post = $this->postService->create([
            'status' => 'published',
            'published_at' => $futureDate,
            'translations' => [
                'en' => [
                    'title' => 'Initially Scheduled',
                    'content' => 'Initial content',
                ],
            ],
        ], $user->id);

        $this->assertEquals(PostStatus::SCHEDULED, $post->status);

        $pastDate = now()->subHours(2)->format('Y-m-d H:i:s');

        $updatedPost = $this->postService->update($post, [
            'status' => 'published',
            'published_at' => $pastDate,
            'translations' => [
                'en' => [
                    'title' => 'Now Published',
                    'content' => 'Updated content',
                ],
            ],
        ]);

        $this->assertEquals(PostStatus::PUBLISHED, $updatedPost->status);
        $this->assertTrue($updatedPost->isPublished());
        $this->assertFalse($updatedPost->isScheduled());
        $this->assertNull($updatedPost->scheduled_at);
        $this->assertNotNull($updatedPost->published_at);
    }
}
