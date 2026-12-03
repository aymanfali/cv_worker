<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_list_active_categories_publicly(): void
    {
        $category = Category::factory()->create(['is_active' => true]);
        Category::factory()->create(['is_active' => false]);

        $response = $this->getJson('/api/v1/categories');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Categories retrieved successfully.')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $category->id)
            ->assertJsonStructure(['success', 'message', 'data', 'meta', 'links']);
    }

    public function test_can_show_category_by_id_or_slug(): void
    {
        $category = Category::factory()->create([
            'slug' => 'tech-news',
            'is_active' => true,
        ]);

        $response = $this->getJson("/api/v1/categories/{$category->slug}");

        $response->assertOk()
            ->assertJsonPath('data.id', $category->id)
            ->assertJsonPath('data.slug', 'tech-news');
    }

    public function test_authenticated_user_can_create_category(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test_token')->plainTextToken;

        $payload = [
            'slug' => 'gaming',
            'is_active' => true,
            'translations' => [
                'en' => [
                    'name' => 'Gaming',
                    'description' => 'Gaming category description',
                ],
                'ar' => [
                    'name' => 'ألعاب',
                    'description' => 'وصف تصنيف الألعاب',
                ],
            ],
        ];

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/categories', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.slug', 'gaming')
            ->assertJsonPath('data.name', 'Gaming');

        $this->assertDatabaseHas('categories', ['slug' => 'gaming']);
    }

    public function test_api_locale_switching_header(): void
    {
        $category = Category::factory()->create(['is_active' => true]);
        $category->translations()->updateOrCreate(['locale' => 'en'], ['name' => 'Technology']);
        $category->translations()->updateOrCreate(['locale' => 'ar'], ['name' => 'تكنولوجيا']);

        // 1. Header localization
        $responseEn = $this->withHeader('Accept-Language', 'en')
            ->getJson("/api/v1/categories/{$category->id}");
        $responseEn->assertOk()->assertJsonPath('data.name', 'Technology');

        $responseAr = $this->withHeader('Accept-Language', 'ar')
            ->getJson("/api/v1/categories/{$category->id}");
        $responseAr->assertOk()->assertJsonPath('data.name', 'تكنولوجيا');

        // 2. URL Prefix localization
        $responseUrlAr = $this->getJson("/api/v1/ar/categories/{$category->id}");
        $responseUrlAr->assertOk()->assertJsonPath('data.name', 'تكنولوجيا');

        $responseUrlEn = $this->getJson("/api/v1/en/categories/{$category->id}");
        $responseUrlEn->assertOk()->assertJsonPath('data.name', 'Technology');

        // 3. Query Parameter localization
        $responseQueryAr = $this->getJson("/api/v1/categories/{$category->id}?locale=ar");
        $responseQueryAr->assertOk()->assertJsonPath('data.name', 'تكنولوجيا');
    }

    public function test_authenticated_user_can_update_category(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test_token')->plainTextToken;
        $category = Category::factory()->create();

        $payload = [
            'slug' => 'updated-slug',
            'is_active' => true,
            'translations' => [
                'en' => [
                    'name' => 'Updated Category',
                ],
            ],
        ];

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->putJson("/api/v1/categories/{$category->id}", $payload);

        $response->assertOk()
            ->assertJsonPath('data.slug', 'updated-slug')
            ->assertJsonPath('data.name', 'Updated Category');
    }

    public function test_authenticated_user_can_delete_category(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test_token')->plainTextToken;
        $category = Category::factory()->create();

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->deleteJson("/api/v1/categories/{$category->id}");

        $response->assertNoContent();
        $this->assertSoftDeleted('categories', ['id' => $category->id]);
    }

    public function test_unsupported_method_uses_standard_error_contract(): void
    {
        $this->patchJson('/api/v1/categories')
            ->assertMethodNotAllowed()
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', 'METHOD_NOT_ALLOWED');
    }
}
