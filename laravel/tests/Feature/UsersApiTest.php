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
}
