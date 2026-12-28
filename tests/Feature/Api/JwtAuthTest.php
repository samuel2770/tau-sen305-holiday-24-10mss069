<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class JwtAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_receive_jwt_token(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Test Student',
            'email' => 'student@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'access_token',
                'token_type',
                'expires_in',
                'user' => ['id', 'name', 'email'],
            ])
            ->assertJsonPath('token_type', 'bearer')
            ->assertJsonPath('user.email', 'student@example.com');

        $this->assertDatabaseHas('users', ['email' => 'student@example.com']);
    }

    public function test_register_returns_422_on_validation_failure(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'A',
            'email' => 'taken@example.com',
            'password' => 'short',
            'password_confirmation' => 'mismatch',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_user_can_login_and_fetch_me_endpoint(): void
    {
        $user = User::factory()->create([
            'email' => 'author@example.com',
            'password' => Hash::make('secret123'),
        ]);

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'author@example.com',
            'password' => 'secret123',
        ]);

        $login->assertStatus(200)
            ->assertJsonStructure(['access_token', 'token_type', 'expires_in', 'user']);

        $token = $login->json('access_token');

        $me = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/auth/me');

        $me->assertStatus(200)
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.email', 'author@example.com');
    }

    public function test_login_fails_with_401_on_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'author@example.com',
            'password' => Hash::make('secret123'),
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'author@example.com',
            'password' => 'wrong-password',
        ])->assertStatus(401);
    }

    public function test_protected_me_endpoint_returns_401_without_token_even_without_accept_json(): void
    {
        $this->get('/api/v1/auth/me')->assertStatus(401);
    }

    public function test_user_can_refresh_and_logout_jwt_token(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('secret123'),
        ]);

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'secret123',
        ]);

        $token = $login->json('access_token');
        Auth::forgetGuards();
        app('tymon.jwt')->unsetToken();

        $refresh = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/auth/refresh');

        $refresh->assertStatus(200)
            ->assertJsonStructure(['access_token', 'token_type', 'expires_in']);

        $newToken = $refresh->json('access_token');
        $this->assertNotSame($token, $newToken);

        Auth::forgetGuards();
        app('tymon.jwt')->unsetToken();

        $this->withHeader('Authorization', "Bearer {$newToken}")
            ->postJson('/api/v1/auth/logout')
            ->assertStatus(200);

        Auth::forgetGuards();
        app('tymon.jwt')->unsetToken();

        $this->withHeader('Authorization', "Bearer {$newToken}")
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401);
    }
}
