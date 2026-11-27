<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserAvatarTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_set_a_user_avatar_from_the_media_library(): void
    {
        $admin = User::factory()->create()->assignRole('admin');
        $editor = User::factory()->create()->assignRole('editor');
        $url = 'https://example.com/storage/7/pic.png';

        $this->actingAs($admin)
            ->putJson("/api/users/{$editor->id}", ['avatar_url' => $url])
            ->assertOk();

        $this->assertSame($url, $editor->fresh()->avatar);
    }

    public function test_admin_can_create_a_user_with_an_avatar_url(): void
    {
        $admin = User::factory()->create()->assignRole('admin');
        $url = 'https://example.com/storage/8/pic.png';

        $this->actingAs($admin)->postJson('/api/users', [
            'name' => 'New Editor',
            'email' => 'new@example.com',
            'password' => 'password123',
            'role' => 'editor',
            'avatar_url' => $url,
        ])->assertCreated();

        $this->assertSame($url, User::where('email', 'new@example.com')->first()->avatar);
    }

    public function test_removing_a_user_avatar_from_the_dashboard_clears_it(): void
    {
        $admin = User::factory()->create()->assignRole('admin');
        $editor = User::factory()->create()->assignRole('editor');
        $editor->update(['avatar' => 'https://example.com/storage/9/pic.png']);

        $this->actingAs($admin)
            ->putJson("/api/users/{$editor->id}", ['remove_avatar' => '1'])
            ->assertOk();

        $this->assertNull($editor->fresh()->avatar);
    }
}
