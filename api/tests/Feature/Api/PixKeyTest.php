<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Domain\PixKey\Models\PixKey;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PixKeyTest extends TestCase
{
    use RefreshDatabase;

    // ─── Listagem ─────────────────────────────────────────────────────────────

    public function test_user_can_list_own_pix_keys(): void
    {
        $user = User::factory()->create();

        PixKey::create([
            'user_id' => $user->id,
            'type'    => 'phone',
            'key'     => '11999990000',
            'status'  => true,
        ]);

        $this->actingAs($user)
            ->getJson('/api/pix-keys')
            ->assertOk()
            ->assertJsonStructure(['data'])
            ->assertJsonCount(1, 'data');
    }

    public function test_user_cannot_see_other_users_pix_keys(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        PixKey::create([
            'user_id' => $userB->id,
            'type'    => 'phone',
            'key'     => '11999990001',
            'status'  => true,
        ]);

        $response = $this->actingAs($userA)->getJson('/api/pix-keys');

        $response->assertOk();
        $this->assertCount(0, $response->json('data'));
    }

    // ─── Criação ──────────────────────────────────────────────────────────────

    public function test_user_can_create_phone_pix_key(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/pix-keys', [
                'type' => 'phone',
                'key'  => '(11) 99999-0000',
            ])->assertStatus(201)
            ->assertJsonPath('data.type', 'phone')
            ->assertJsonPath('data.key', '11999990000');
    }

    public function test_creating_duplicate_phone_key_returns_422(): void
    {
        $user = User::factory()->create();

        PixKey::create([
            'user_id' => $user->id,
            'type'    => 'phone',
            'key'     => '11999990000',
            'status'  => true,
        ]);

        $this->actingAs($user)
            ->postJson('/api/pix-keys', [
                'type' => 'phone',
                'key'  => '11999990000',
            ])->assertStatus(422);
    }

    public function test_create_pix_key_with_invalid_phone_returns_422(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/pix-keys', [
                'type' => 'phone',
                'key'  => '123',
            ])->assertStatus(422)
            ->assertJsonStructure(['errors' => ['key']]);
    }

    // ─── Toggle ───────────────────────────────────────────────────────────────

    public function test_user_can_toggle_pix_key_status(): void
    {
        $user = User::factory()->create();

        $pixKey = PixKey::create([
            'user_id' => $user->id,
            'type'    => 'phone',
            'key'     => '11999990000',
            'status'  => true,
        ]);

        $this->actingAs($user)
            ->patchJson("/api/pix-keys/{$pixKey->id}/toggle")
            ->assertOk()
            ->assertJsonPath('data.status', false);

        $this->assertDatabaseHas('pix_keys', [
            'id'     => $pixKey->id,
            'status' => false,
        ]);
    }

    public function test_toggle_another_users_pix_key_returns_404(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $pixKey = PixKey::create([
            'user_id' => $userB->id,
            'type'    => 'phone',
            'key'     => '11999990002',
            'status'  => true,
        ]);

        $this->actingAs($userA)
            ->patchJson("/api/pix-keys/{$pixKey->id}/toggle")
            ->assertStatus(404);
    }

    // ─── Remoção ──────────────────────────────────────────────────────────────

    public function test_user_can_delete_phone_pix_key(): void
    {
        $user = User::factory()->create();

        $pixKey = PixKey::create([
            'user_id' => $user->id,
            'type'    => 'phone',
            'key'     => '11999990000',
            'status'  => true,
        ]);

        $this->actingAs($user)
            ->deleteJson("/api/pix-keys/{$pixKey->id}")
            ->assertOk()
            ->assertJsonStructure(['message']);

        $this->assertDatabaseMissing('pix_keys', ['id' => $pixKey->id]);
    }

    public function test_cannot_delete_email_pix_key(): void
    {
        $user = User::factory()->create();

        $pixKey = PixKey::create([
            'user_id' => $user->id,
            'type'    => 'email',
            'key'     => $user->email,
            'status'  => true,
        ]);

        $this->actingAs($user)
            ->deleteJson("/api/pix-keys/{$pixKey->id}")
            ->assertStatus(422);
    }

    public function test_cannot_delete_document_pix_key(): void
    {
        $user = User::factory()->create(['document' => '52998224725']);

        $pixKey = PixKey::create([
            'user_id' => $user->id,
            'type'    => 'document',
            'key'     => '52998224725',
            'status'  => true,
        ]);

        $this->actingAs($user)
            ->deleteJson("/api/pix-keys/{$pixKey->id}")
            ->assertStatus(422);
    }

    public function test_delete_another_users_pix_key_returns_404(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $pixKey = PixKey::create([
            'user_id' => $userB->id,
            'type'    => 'phone',
            'key'     => '11999990003',
            'status'  => true,
        ]);

        $this->actingAs($userA)
            ->deleteJson("/api/pix-keys/{$pixKey->id}")
            ->assertStatus(404);
    }

    // ─── Autenticação ─────────────────────────────────────────────────────────

    public function test_unauthenticated_user_cannot_access_pix_keys(): void
    {
        $this->getJson('/api/pix-keys')->assertStatus(401);
    }
}
