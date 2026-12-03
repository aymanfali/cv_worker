<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RichContentApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_post_html_is_sanitized_server_side(): void
    {
        $user = User::factory()->author()->create();
        $response = $this->actingAs($user, 'sanctum')->postJson('/api/v1/en/posts', [
            'status' => 'draft',
            'translations' => ['en' => ['title' => 'Safe post', 'content' => '<p>Hello</p><script>alert(1)</script><img src="javascript:alert(1)">']],
        ]);
        $response->assertCreated();
        $this->assertStringNotContainsString('<script', $response->json('data.content'));
        $this->assertStringNotContainsString('javascript:', $response->json('data.content'));
    }

    public function test_regular_user_can_create_posts(): void
    {
        $this->actingAs(User::factory()->create(), 'sanctum')->postJson('/api/v1/en/posts', [
            'status' => 'draft',
            'translations' => [
                'en' => [
                    'title' => 'Regular user post',
                    'content' => 'Regular users can create posts.',
                ],
            ],
        ])->assertCreated();
    }
}
