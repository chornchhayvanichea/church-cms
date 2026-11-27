<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class AuthTokenTest extends TestCase
{
    use RefreshDatabase;

    private function loginToken(string $email = 'user@example.com', string $password = 'password'): string
    {
        User::factory()->create(['email' => $email]);

        return $this->postJson('/api/login', [
            'email' => $email,
            'password' => $password,
        ])->assertOk()->json('token');
    }

    public function test_login_with_valid_credentials_returns_a_token(): void
    {
        User::factory()->create(['email' => 'user@example.com']);

        $response = $this->postJson('/api/login', [
            'email' => 'user@example.com',
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'user has logged in successfully!')
            ->assertJsonStructure(['token']);

        $this->assertNotEmpty($response->json('token'));
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_issued_token_records_an_expiry_seven_days_out(): void
    {
        User::factory()->create(['email' => 'user@example.com']);

        $this->postJson('/api/login', [
            'email' => 'user@example.com',
            'password' => 'password',
        ])->assertOk();

        $token = PersonalAccessToken::sole();

        $this->assertNotNull($token->expires_at, 'expires_at must not be null, or pruning has nothing to act on');
        $this->assertEqualsWithDelta(
            now()->addMinutes(10080)->timestamp,
            $token->expires_at->timestamp,
            60,
        );
    }

    public function test_expired_token_is_rejected(): void
    {
        $user = User::factory()->create();
        $plainText = $user->createToken('spa', ['*'], now()->subMinute())->plainTextToken;

        $this->withHeader('Authorization', "Bearer {$plainText}")
            ->getJson('/api/user')
            ->assertUnauthorized();
    }

    public function test_prune_command_removes_expired_tokens_and_keeps_live_ones(): void
    {
        $user = User::factory()->create();
        // Older than the 24h retention window the scheduled prune uses.
        $user->createToken('old', ['*'], now()->subDays(30));
        $live = $user->createToken('live', ['*'], now()->addDay());

        $this->artisan('sanctum:prune-expired', ['--hours' => 24])->assertSuccessful();

        $this->assertSame(1, PersonalAccessToken::count());
        $this->assertNotNull(PersonalAccessToken::where('name', 'live')->first());
        $this->assertSame($user->id, $live->accessToken->tokenable_id);
    }

    public function test_login_with_invalid_password_is_rejected(): void
    {
        User::factory()->create(['email' => 'user@example.com']);

        $this->postJson('/api/login', [
            'email' => 'user@example.com',
            'password' => 'wrong-password',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('message');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_with_unknown_email_is_rejected(): void
    {
        $this->postJson('/api/login', [
            'email' => 'nobody@example.com',
            'password' => 'password',
        ])->assertUnprocessable();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_requires_email_and_password(): void
    {
        $this->postJson('/api/login', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_login_does_not_leak_the_password_hash(): void
    {
        User::factory()->create(['email' => 'user@example.com']);

        $response = $this->postJson('/api/login', [
            'email' => 'user@example.com',
            'password' => 'password',
        ]);

        $this->assertArrayNotHasKey('password', $response->json());
    }

    public function test_bearer_token_authenticates_the_user_endpoint(): void
    {
        $user = User::factory()->create(['email' => 'user@example.com']);

        $token = $this->postJson('/api/login', [
            'email' => 'user@example.com',
            'password' => 'password',
        ])->json('token');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.email', 'user@example.com')
            ->assertJsonMissingPath('data.password');
    }

    public function test_user_endpoint_without_a_token_is_rejected(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();
    }

    public function test_user_endpoint_with_an_invalid_token_is_rejected(): void
    {
        $this->withHeader('Authorization', 'Bearer not-a-real-token')
            ->getJson('/api/user')
            ->assertUnauthorized();
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $token = $this->loginToken();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/logout')
            ->assertOk()
            ->assertJsonPath('message', 'user has logged out successfully!');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_revoked_token_can_no_longer_authenticate(): void
    {
        $token = $this->loginToken();

        $this->withHeader('Authorization', "Bearer {$token}")->postJson('/api/logout')->assertOk();

        // The guard is cached per app instance; a real request rebuilds it.
        Auth::forgetGuards();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/user')
            ->assertUnauthorized();
    }

    public function test_logout_only_revokes_the_token_used_for_the_request(): void
    {
        $user = User::factory()->create(['email' => 'user@example.com']);

        $first = $this->postJson('/api/login', [
            'email' => 'user@example.com',
            'password' => 'password',
        ])->json('token');

        $second = $this->postJson('/api/login', [
            'email' => 'user@example.com',
            'password' => 'password',
        ])->json('token');

        $this->withHeader('Authorization', "Bearer {$first}")->postJson('/api/logout')->assertOk();

        // The other device's token must still work.
        $this->withHeader('Authorization', "Bearer {$second}")
            ->getJson('/api/user')
            ->assertOk();

        $this->assertSame(1, PersonalAccessToken::query()->where('tokenable_id', $user->id)->count());
    }

    public function test_token_authenticates_protected_resources(): void
    {
        $token = $this->loginToken();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/blogs')
            ->assertOk();
    }

    public function test_protected_resources_without_a_token_are_rejected(): void
    {
        $this->getJson('/api/blogs')->assertUnauthorized();
    }

    public function test_role_restricted_routes_still_enforce_roles(): void
    {
        User::factory()->create(['email' => 'editor@example.com'])->assignRole('editor');

        $token = $this->postJson('/api/login', [
            'email' => 'editor@example.com',
            'password' => 'password',
        ])->json('token');

        // Editors may not list users; only admin|dev may.
        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/users')
            ->assertForbidden();
    }

    public function test_admin_role_still_grants_access_to_admin_routes(): void
    {
        User::factory()->create(['email' => 'admin@example.com'])->assignRole('admin');

        $token = $this->postJson('/api/login', [
            'email' => 'admin@example.com',
            'password' => 'password',
        ])->json('token');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/users')
            ->assertOk();
    }
}
