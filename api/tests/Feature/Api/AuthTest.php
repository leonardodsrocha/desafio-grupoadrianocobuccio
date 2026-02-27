<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    // CPF válido para uso exclusivo em testes (não corresponde a nenhum cidadão real)
    private const VALID_CPF = '52998224725';

    // ─── Registro ─────────────────────────────────────────────────────────────

    public function test_user_can_register(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name'                  => 'Test User',
            'email'                 => 'test@example.com',
            'document'              => self::VALID_CPF,
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertStatus(201)->assertJsonStructure(['message']);

        $this->assertDatabaseHas('users', ['email' => 'test@example.com']);
    }

    public function test_register_does_not_return_token(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name'                  => 'Test User',
            'email'                 => 'test@example.com',
            'document'              => self::VALID_CPF,
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertStatus(201);
        $this->assertArrayNotHasKey('token', $response->json());
    }

    public function test_register_fails_with_duplicate_email(): void
    {
        User::factory()->create(['email' => 'test@example.com']);

        $response = $this->postJson('/api/auth/register', [
            'name'                  => 'Another User',
            'email'                 => 'test@example.com',
            'document'              => self::VALID_CPF,
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('errors.email.0', 'Este e-mail já está cadastrado.');
    }

    public function test_register_fails_with_invalid_document(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name'                  => 'Test User',
            'email'                 => 'test@example.com',
            'document'              => '00000000000',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('errors.document.0', 'O CPF informado é inválido.');
    }

    public function test_register_fails_when_required_fields_are_missing(): void
    {
        $this->postJson('/api/auth/register', [])
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['name', 'email', 'document', 'password']]);
    }

    // ─── Login ────────────────────────────────────────────────────────────────

    public function test_user_can_login(): void
    {
        User::factory()->create([
            'email'    => 'test@example.com',
            'password' => bcrypt('password123'),
        ]);

        $this->postJson('/api/auth/login', [
            'email'    => 'test@example.com',
            'password' => 'password123',
        ])->assertOk()
            ->assertJsonStructure(['message', 'user', 'token']);
    }

    public function test_login_blocks_unverified_email(): void
    {
        User::factory()->unverified()->create([
            'email'    => 'unverified@example.com',
            'password' => bcrypt('password123'),
        ]);

        $this->postJson('/api/auth/login', [
            'email'    => 'unverified@example.com',
            'password' => 'password123',
        ])->assertStatus(403)
            ->assertJsonPath('email_not_verified', true);
    }

    public function test_login_fails_with_wrong_credentials(): void
    {
        User::factory()->create(['email' => 'test@example.com']);

        $this->postJson('/api/auth/login', [
            'email'    => 'test@example.com',
            'password' => 'wrong-password',
        ])->assertStatus(401);
    }

    // ─── Perfil e sessão ──────────────────────────────────────────────────────

    public function test_authenticated_user_can_get_profile(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', $user->email);
    }

    public function test_unauthenticated_request_returns_401(): void
    {
        $this->getJson('/api/auth/me')->assertStatus(401);
    }

    public function test_user_can_logout(): void
    {
        $user  = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/auth/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Logout realizado com sucesso.');
    }

    // ─── Reenvio de verificação ───────────────────────────────────────────────

    public function test_resend_verification_for_already_verified_user_returns_422(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/auth/resend-verification')
            ->assertStatus(422);
    }

    public function test_resend_verification_public_always_returns_success_message(): void
    {
        $this->postJson('/api/auth/resend-verification-public', [
            'email' => 'nonexistent@example.com',
        ])->assertOk()
            ->assertJsonStructure(['message']);
    }

    // ─── Verificação de documento ─────────────────────────────────────────────

    public function test_check_document_returns_available_for_unused_cpf(): void
    {
        $this->getJson('/api/auth/check-document?document=' . self::VALID_CPF)
            ->assertOk()
            ->assertJsonPath('available', true);
    }

    public function test_check_document_returns_unavailable_when_document_is_taken(): void
    {
        User::factory()->create(['document' => self::VALID_CPF]);

        $this->getJson('/api/auth/check-document?document=' . self::VALID_CPF)
            ->assertOk()
            ->assertJsonPath('available', false);
    }
}
