<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_update_profile_and_avatar(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $response = $this->actingAs($user, 'sanctum')->postJson('/api/v1/en/auth/profile', [
            'name' => 'Updated Name', 'username' => 'updated-user', 'email' => $user->email, 'bio' => 'About me', 'avatar' => UploadedFile::fake()->image('avatar.jpg'),
        ]);
        $response->assertOk()->assertJsonPath('data.username', 'updated-user')->assertJsonPath('data.bio', 'About me');
        Storage::disk('public')->assertExists($user->fresh()->avatar);
    }
}
