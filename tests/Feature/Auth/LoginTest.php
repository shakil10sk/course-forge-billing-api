<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create(['password' => Hash::make('correct-horse')]);

        $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'correct-horse',
        ])->assertOk()->assertJsonStructure(['user' => ['id', 'email'], 'token']);
    }

    public function test_login_rejects_invalid_credentials(): void
    {
        $user = User::factory()->create(['password' => Hash::make('correct-horse')]);

        $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'wrong',
        ])->assertStatus(422)->assertJsonValidationErrors(['email']);
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/auth/logout')
            ->assertOk();

        $this->assertCount(0, $user->fresh()->tokens);
    }

    public function test_repeated_failed_logins_are_throttled(): void
    {
        User::factory()->create([
            'email' => 'victim@example.com',
            'password' => Hash::make('correct-horse'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/auth/login', [
                'email' => 'victim@example.com',
                'password' => 'wrong',
            ])->assertStatus(422);
        }

        // Sixth attempt — even with the right password — should be throttled.
        $response = $this->postJson('/api/auth/login', [
            'email' => 'victim@example.com',
            'password' => 'correct-horse',
        ])->assertStatus(422);

        $errors = $response->json('errors.email.0');
        $this->assertStringContainsString('Too many failed attempts', $errors);
    }

    public function test_logging_in_again_with_same_device_name_revokes_the_previous_token(): void
    {
        $user = User::factory()->create(['password' => Hash::make('correct-horse')]);
        $oldToken = $user->createToken('iphone')->plainTextToken;

        $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'correct-horse',
            'device_name' => 'iphone',
        ])->assertOk();

        // Old token should be revoked.
        $this->assertCount(1, $user->fresh()->tokens);
        $this->withHeader('Authorization', "Bearer {$oldToken}")
            ->getJson('/api/me')
            ->assertUnauthorized();
    }
}
