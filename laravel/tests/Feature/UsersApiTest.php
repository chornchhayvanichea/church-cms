<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UsersApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_index_filters_by_role(): void
    {
        $admin = User::factory()->create()->assignRole('admin');
        User::factory()->create()->assignRole('editor');
        User::factory()->create()->assignRole('admin');

        $this->actingAs($admin)
            ->getJson('/api/users?filter[role]=editor')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.role', 'editor');
    }

    public function test_users_index_has_no_role_column_error(): void
    {
        $admin = User::factory()->create()->assignRole('admin');

        $this->actingAs($admin)
            ->getJson('/api/users?filter[role]=admin')
            ->assertOk();
    }

    public function test_admin_cannot_delete_themselves(): void
    {
        $admin = User::factory()->create()->assignRole('admin');

        $this->actingAs($admin)
            ->deleteJson("/api/users/{$admin->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_admin_cannot_update_delete_or_demote_another_admin(): void
    {
        $admin = User::factory()->create()->assignRole('admin');
        $other = User::factory()->create()->assignRole('admin');

        $this->actingAs($admin)
            ->putJson("/api/users/{$other->id}", ['name' => 'Changed'])
            ->assertForbidden();

        $this->actingAs($admin)
            ->putJson("/api/users/{$other->id}", ['role' => 'editor'])
            ->assertForbidden();

        $this->actingAs($admin)
            ->deleteJson("/api/users/{$other->id}")
            ->assertForbidden();

        $fresh = $other->fresh();
        $this->assertNotSame('Changed', $fresh->name);
        $this->assertTrue($fresh->hasRole('admin'));
    }

    public function test_admin_can_still_manage_editors(): void
    {
        $admin = User::factory()->create()->assignRole('admin');
        $editor = User::factory()->create()->assignRole('editor');

        $this->actingAs($admin)
            ->putJson("/api/users/{$editor->id}", ['name' => 'Renamed'])
            ->assertOk();

        $this->actingAs($admin)
            ->deleteJson("/api/users/{$editor->id}")
            ->assertOk();
    }

    public function test_dev_can_manage_admins(): void
    {
        $dev = User::factory()->create()->assignRole('dev');
        $admin = User::factory()->create()->assignRole('admin');

        $this->actingAs($dev)
            ->putJson("/api/users/{$admin->id}", ['name' => 'Renamed'])
            ->assertOk();

        $this->actingAs($dev)
            ->deleteJson("/api/users/{$admin->id}")
            ->assertOk();
    }

    public function test_users_cannot_demote_themselves(): void
    {
        foreach (['admin', 'dev'] as $role) {
            $user = User::factory()->create()->assignRole($role);

            $this->actingAs($user)
                ->putJson("/api/users/{$user->id}", ['role' => 'editor'])
                ->assertForbidden();

            $this->assertTrue($user->fresh()->hasRole($role));
        }
    }

    public function test_only_dev_can_assign_the_dev_role(): void
    {
        $admin = User::factory()->create()->assignRole('admin');
        $editor = User::factory()->create()->assignRole('editor');

        $this->actingAs($admin)
            ->putJson("/api/users/{$editor->id}", ['role' => 'dev'])
            ->assertForbidden();

        $this->actingAs($admin)
            ->postJson('/api/users', [
                'name' => 'New Dev',
                'email' => 'dev@example.com',
                'password' => 'password123',
                'role' => 'dev',
            ])
            ->assertForbidden();

        $dev = User::factory()->create()->assignRole('dev');
        $this->actingAs($dev)
            ->putJson("/api/users/{$editor->id}", ['role' => 'dev'])
            ->assertOk();

        $this->assertTrue($editor->fresh()->hasRole('dev'));
    }
}
