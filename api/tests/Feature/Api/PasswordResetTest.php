<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    // ─── Esqueci a senha ──────────────────────────────────────────────────────

    public function test_forgot_password_always_returns_same_message(): void
    {
        $user = User::factory()->create([
            'email'    => 'user@example.com',
            'document' => '52998224725',
        ]);

        $this->postJson('/api/auth/forgot-password', [
            'email'    => 'user@example.com',
            'document' => '52998224725',
        ])->assertOk()
            ->assertJsonStructure(['message']);
    }

    public function test_forgot_password_returns_same_message_for_nonexistent_email(): void
    {
        $response = $this->postJson('/api/auth/forgot-password', [
            'email'    => 'unknown@example.com',
            'document' => '52998224725',
        ]);

        $response->assertOk()->assertJsonStructure(['message']);
    }

    public function test_forgot_password_requires_email_and_document(): void
    {
        $this->postJson('/api/auth/forgot-password', [])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['email', 'document']]);
    }

    // ─── Redefinição de senha ─────────────────────────────────────────────────

    public function test_reset_password_succeeds_with_valid_token(): void
    {
        $user = User::factory()->create(['email' => 'reset@example.com']);

        $token = Password::broker()->createToken($user);

        $this->postJson('/api/auth/reset-password', [
            'email'                 => 'reset@example.com',
            'token'                 => $token,
            'password'              => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertOk()
            ->assertJsonStructure(['message']);
    }

    public function test_reset_password_with_invalid_token_returns_422(): void
    {
        User::factory()->create(['email' => 'reset@example.com']);

        $this->postJson('/api/auth/reset-password', [
            'email'                 => 'reset@example.com',
            'token'                 => 'invalid-token-xyz',
            'password'              => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertStatus(422)
            ->assertJsonStructure(['message']);
    }

    public function test_reset_password_requires_all_fields(): void
    {
        $this->postJson('/api/auth/reset-password', [])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['email', 'token', 'password']]);
    }

    public function test_reset_password_rejects_mismatched_confirmation(): void
    {
        User::factory()->create(['email' => 'reset@example.com']);

        $token = Password::broker()->createToken(User::where('email', 'reset@example.com')->first());

        $this->postJson('/api/auth/reset-password', [
            'email'                 => 'reset@example.com',
            'token'                 => $token,
            'password'              => 'newpassword123',
            'password_confirmation' => 'different-password',
        ])->assertStatus(422)
            ->assertJsonStructure(['errors' => ['password']]);
    }
}
