<?php

namespace Tests\Feature\Api;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReactionApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_add_change_and_remove_one_reaction(): void
    {
        $post = Post::factory()->create();
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum')->putJson("/api/v1/en/posts/{$post->id}/reactions", ['type' => 'like'])->assertOk()->assertJsonPath('data.current', 'like');
        $this->actingAs($user, 'sanctum')->putJson("/api/v1/en/posts/{$post->id}/reactions", ['type' => 'love'])->assertOk()->assertJsonPath('data.counts.like', 0)->assertJsonPath('data.counts.love', 1);
        $this->actingAs($user, 'sanctum')->putJson("/api/v1/en/posts/{$post->id}/reactions", ['type' => null])->assertOk()->assertJsonPath('data.total', 0);
        $this->assertDatabaseCount('post_reactions', 0);
    }
}
