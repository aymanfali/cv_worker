<?php

namespace Tests\Feature\Api;

use App\Enums\PostStatus;
use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_list_published_posts_publicly(): void
    {
        $publishedPost = Post::factory()->create([
            'status' => PostStatus::PUBLISHED,
            'published_at' => now()->subDay(),
        ]);
        $draftPost = Post::factory()->create([
            'status' => PostStatus::DRAFT,
        ]);

        $response = $this->getJson('/api/v1/posts');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Posts retrieved successfully.')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $publishedPost->id)
            ->assertJsonStructure(['success', 'message', 'data', 'meta' => ['current_page', 'last_page', 'per_page', 'total'], 'links' => ['first', 'last', 'prev', 'next']]);
    }

    public function test_can_show_post_by_id_or_slug(): void
    {
        $post = Post::factory()->create([
            'status' => PostStatus::PUBLISHED,
            'published_at' => now()->subDay(),
        ]);
        $post->translations()->updateOrCreate(
            ['locale' => 'en'],
            [
                'title' => 'Sample Post Title',
                'slug' => 'sample-post-title',
                'content' => 'Sample post content.',
            ]
        );

        $response = $this->getJson('/api/v1/posts/sample-post-title');

        $response->assertOk()
            ->assertJsonPath('data.id', $post->id)
            ->assertJsonPath('data.slug', 'sample-post-title')
            ->assertJsonPath('data.title', 'Sample Post Title');
    }

    public function test_post_api_supports_localization_via_prefix_query_and_header(): void
    {
        $post = Post::factory()->create([
            'status' => PostStatus::PUBLISHED,
            'published_at' => now()->subDay(),
        ]);
        $post->translations()->updateOrCreate(
            ['locale' => 'en'],
            ['title' => 'English Title', 'slug' => 'english-title', 'content' => 'Content EN']
        );
        $post->translations()->updateOrCreate(
            ['locale' => 'ar'],
            ['title' => 'عنوان عربي', 'slug' => 'arabic-title', 'content' => 'محتوى عربي']
        );

        // 1. URL Prefix localization
        $resUrlAr = $this->getJson("/api/v1/ar/posts/{$post->id}");
        $resUrlAr->assertOk()->assertJsonPath('data.title', 'عنوان عربي');

        // 2. Query parameter localization
        $resQueryAr = $this->getJson("/api/v1/posts/{$post->id}?locale=ar");
        $resQueryAr->assertOk()->assertJsonPath('data.title', 'عنوان عربي');

        // 3. Header localization
        $resHeaderAr = $this->withHeader('Accept-Language', 'ar')->getJson("/api/v1/posts/{$post->id}");
        $resHeaderAr->assertOk()->assertJsonPath('data.title', 'عنوان عربي');
    }

    public function test_authenticated_user_can_create_post(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test_token')->plainTextToken;
        $category = Category::factory()->create();

        $payload = [
            'category_id' => $category->id,
            'status' => PostStatus::PUBLISHED->value,
            'is_featured' => true,
            'allow_comments' => true,
            'translations' => [
                'en' => [
                    'title' => 'First API Post',
                    'slug' => 'first-api-post',
                    'excerpt' => 'An API post excerpt',
                    'content' => 'Full body content of the API post.',
                ],
                'ar' => [
                    'title' => 'مقال واجهة البرمجة الأول',
                    'slug' => 'first-api-post-ar',
                    'excerpt' => 'ملخص المقال',
                    'content' => 'المحتوى الكامل للمقال.',
                ],
            ],
        ];

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/posts', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.title', 'First API Post')
            ->assertJsonPath('data.category_id', $category->id);

        $this->assertDatabaseHas('posts', ['category_id' => $category->id]);
    }

    public function test_authenticated_user_can_update_post(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test_token')->plainTextToken;
        $post = Post::factory()->create(['user_id' => $user->id]);

        $payload = [
            'status' => PostStatus::PUBLISHED->value,
            'translations' => [
                'en' => [
                    'title' => 'Updated Post Title',
                    'content' => 'Updated post body.',
                ],
            ],
        ];

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->putJson("/api/v1/posts/{$post->id}", $payload);

        $response->assertOk()
            ->assertJsonPath('data.title', 'Updated Post Title');
    }

    public function test_authenticated_user_can_delete_post(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test_token')->plainTextToken;
        $post = Post::factory()->create(['user_id' => $user->id]);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->deleteJson("/api/v1/posts/{$post->id}");

        $response->assertNoContent();
        $this->assertSoftDeleted('posts', ['id' => $post->id]);
    }

    public function test_post_validation_errors_use_standard_contract(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/posts', [])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['success', 'message', 'code', 'errors']);
    }

    public function test_missing_post_uses_standard_not_found_contract(): void
    {
        $this->getJson('/api/v1/posts/missing-post')
            ->assertNotFound()
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', 'NOT_FOUND');
    }

    public function test_unauthenticated_user_cannot_create_post(): void
    {
        $this->postJson('/api/v1/posts', $this->validPostPayload())
            ->assertUnauthorized();
    }

    public function test_admin_can_create_post(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/posts', $this->validPostPayload())
            ->assertCreated();

        $this->assertDatabaseHas('posts', ['user_id' => $admin->id]);
    }

    public function test_post_owner_cannot_be_spoofed_during_creation(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/posts', [
                ...$this->validPostPayload(),
                'user_id' => $otherUser->id,
            ])
            ->assertCreated();

        $this->assertDatabaseHas('posts', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('posts', ['user_id' => $otherUser->id]);
    }

    public function test_regular_user_cannot_update_another_users_post(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->putJson("/api/v1/posts/{$post->id}", $this->validPostPayload('Unauthorized update'))
            ->assertForbidden();
    }

    public function test_admin_cannot_update_another_users_post(): void
    {
        $admin = User::factory()->admin()->create();
        $post = Post::factory()->create();

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/v1/posts/{$post->id}", $this->validPostPayload('Unauthorized admin update'))
            ->assertForbidden();
    }

    public function test_admin_can_update_their_own_post(): void
    {
        $admin = User::factory()->admin()->create();
        $post = Post::factory()->create(['user_id' => $admin->id]);

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/v1/posts/{$post->id}", $this->validPostPayload('Admin owned update'))
            ->assertOk()
            ->assertJsonPath('data.title', 'Admin owned update');
    }

    public function test_unauthenticated_user_cannot_update_post(): void
    {
        $post = Post::factory()->create();

        $this->putJson("/api/v1/posts/{$post->id}", $this->validPostPayload())
            ->assertUnauthorized();
    }

    public function test_regular_user_cannot_delete_another_users_post(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/v1/posts/{$post->id}")
            ->assertForbidden();

        $this->assertNotSoftDeleted('posts', ['id' => $post->id]);
    }

    public function test_admin_cannot_delete_another_users_post(): void
    {
        $admin = User::factory()->admin()->create();
        $post = Post::factory()->create();

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/posts/{$post->id}")
            ->assertForbidden();

        $this->assertNotSoftDeleted('posts', ['id' => $post->id]);
    }

    public function test_admin_can_delete_their_own_post(): void
    {
        $admin = User::factory()->admin()->create();
        $post = Post::factory()->create(['user_id' => $admin->id]);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/posts/{$post->id}")
            ->assertNoContent();

        $this->assertSoftDeleted('posts', ['id' => $post->id]);
    }

    public function test_unauthenticated_user_cannot_delete_post(): void
    {
        $post = Post::factory()->create();

        $this->deleteJson("/api/v1/posts/{$post->id}")
            ->assertUnauthorized();

        $this->assertNotSoftDeleted('posts', ['id' => $post->id]);
    }

    private function validPostPayload(string $title = 'Authorization Test Post'): array
    {
        return [
            'status' => PostStatus::PUBLISHED->value,
            'translations' => [
                'en' => [
                    'title' => $title,
                    'content' => 'Authorization test post content.',
                ],
            ],
        ];
    }
}
