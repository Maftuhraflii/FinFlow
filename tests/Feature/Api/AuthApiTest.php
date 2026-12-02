<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AuthApiTest extends ApiTestCase
{
    public function test_user_can_register_and_receives_sanctum_token_and_defaults(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'API User',
            'email' => 'api-register@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', 'api-register@example.com')
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'user' => ['id', 'name', 'email'],
                    'token',
                    'token_type',
                ],
            ])
            ->assertJsonMissingPath('data.user.password');

        $user = User::where('email', 'api-register@example.com')->firstOrFail();

        $this->assertSame(7, $user->categories()->where('type', 'income')->count());
        $this->assertSame(10, $user->categories()->where('type', 'expense')->count());
        $this->assertDatabaseHas('accounts', [
            'user_id' => $user->id,
            'name' => 'Cash',
        ]);

        $token = (string) $response->json('data.token');

        $this->getJson('/api/auth/user', $this->authHeaders($token))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.email', 'api-register@example.com');
    }

    public function test_user_can_login_and_receives_token(): void
    {
        $user = User::factory()->create([
            'email' => 'login@example.com',
            'password' => Hash::make('Password123!'),
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'LOGIN@example.com',
            'password' => 'Password123!',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonMissingPath('data.user.password');

        $this->assertNotEmpty($response->json('data.token'));
    }

    public function test_login_fails_with_wrong_password(): void
    {
        User::factory()->create([
            'email' => 'wrong@example.com',
            'password' => Hash::make('Password123!'),
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'wrong@example.com',
            'password' => 'salah-password',
        ])
            ->assertStatus(401)
            ->assertJsonPath('success', false)
            ->assertJsonMissingPath('data.token');
    }

    public function test_login_validation_returns_json_422(): void
    {
        $this->postJson('/api/auth/login', [])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_protected_endpoint_rejects_missing_and_invalid_token(): void
    {
        $this->getJson('/api/auth/user')
            ->assertStatus(401)
            ->assertJsonPath('success', false);

        $this->getJson('/api/auth/user', [
            'Authorization' => 'Bearer token-yang-tidak-valid',
            'Accept' => 'application/json',
        ])
            ->assertStatus(401)
            ->assertJsonPath('success', false);
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $user = User::factory()->create([
            'email' => 'logout@example.com',
            'password' => Hash::make('Password123!'),
        ]);

        $login = $this->postJson('/api/auth/login', [
            'email' => 'logout@example.com',
            'password' => 'Password123!',
        ])->assertOk();

        $token = (string) $login->json('data.token');

        $this->postJson('/api/auth/logout', [], $this->authHeaders($token))
            ->assertOk()
            ->assertJsonPath('success', true);

        // Token yang sama harus langsung ditolak setelah logout.
        $this->getJson('/api/auth/user', $this->authHeaders($token))
            ->assertStatus(401)
            ->assertJsonPath('success', false);

        $this->assertSame(0, $user->tokens()->count());
    }
}
