<?php

namespace Tests\Feature\Api;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_update_own_comment_but_not_another_users_comment(): void
    {
        $post = Post::factory()->create(['allow_comments' => true]);
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $commentId = $this->actingAs($owner, 'sanctum')->postJson("/api/v1/en/posts/{$post->id}/comments", ['body' => 'First'])->assertCreated()->json('data.id');
        $this->actingAs($owner, 'sanctum')->putJson("/api/v1/en/comments/{$commentId}", ['body' => 'Updated'])->assertOk();
        $this->actingAs($other, 'sanctum')->deleteJson("/api/v1/en/comments/{$commentId}")->assertForbidden();
    }

    public function test_comments_are_paginated(): void
    {
        $post = Post::factory()->create();
        $user = User::factory()->create();
        foreach (range(1, 21) as $index) {
            $post->comments()->create(['user_id' => $user->id, 'body' => "Comment {$index}"]);
        }
        $this->getJson("/api/v1/en/posts/{$post->id}/comments")->assertOk()->assertJsonCount(20, 'data')->assertJsonPath('meta.last_page', 2);
    }
}
