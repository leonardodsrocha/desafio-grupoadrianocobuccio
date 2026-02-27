<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Domain\FavoriteAccount\Models\FavoriteAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavoriteAccountTest extends TestCase
{
    use RefreshDatabase;

    // ─── Listagem ─────────────────────────────────────────────────────────────

    public function test_user_can_list_own_favorites(): void
    {
        $owner    = User::factory()->create();
        $favorite = User::factory()->create();

        FavoriteAccount::create([
            'user_id'          => $owner->id,
            'favorite_user_id' => $favorite->id,
        ]);

        $this->actingAs($owner)
            ->getJson('/api/favorites')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_user_cannot_see_another_users_favorites(): void
    {
        $userA    = User::factory()->create();
        $userB    = User::factory()->create();
        $someone  = User::factory()->create();

        FavoriteAccount::create([
            'user_id'          => $userB->id,
            'favorite_user_id' => $someone->id,
        ]);

        $response = $this->actingAs($userA)->getJson('/api/favorites');

        $response->assertOk();
        $this->assertCount(0, $response->json('data'));
    }

    // ─── Adição ───────────────────────────────────────────────────────────────

    public function test_user_can_add_a_favorite(): void
    {
        $owner    = User::factory()->create();
        $favorite = User::factory()->create();

        $this->actingAs($owner)
            ->postJson('/api/favorites', [
                'favorite_user_id' => $favorite->id,
            ])->assertStatus(201)
            ->assertJsonStructure(['message', 'data'])
            ->assertJsonPath('data.account.id', $favorite->id);
    }

    public function test_cannot_favorite_self(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/favorites', [
                'favorite_user_id' => $user->id,
            ])->assertStatus(422);
    }

    public function test_cannot_add_duplicate_favorite(): void
    {
        $owner    = User::factory()->create();
        $favorite = User::factory()->create();

        FavoriteAccount::create([
            'user_id'          => $owner->id,
            'favorite_user_id' => $favorite->id,
        ]);

        $this->actingAs($owner)
            ->postJson('/api/favorites', [
                'favorite_user_id' => $favorite->id,
            ])->assertStatus(422);
    }

    public function test_adding_nonexistent_user_as_favorite_returns_422(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/favorites', [
                'favorite_user_id' => 99999,
            ])->assertStatus(422);
    }

    // ─── Remoção ──────────────────────────────────────────────────────────────

    public function test_user_can_remove_a_favorite(): void
    {
        $owner    = User::factory()->create();
        $favorite = User::factory()->create();

        $record = FavoriteAccount::create([
            'user_id'          => $owner->id,
            'favorite_user_id' => $favorite->id,
        ]);

        $this->actingAs($owner)
            ->deleteJson("/api/favorites/{$record->id}")
            ->assertOk()
            ->assertJsonStructure(['message']);

        $this->assertDatabaseMissing('favorite_accounts', ['id' => $record->id]);
    }

    public function test_cannot_remove_another_users_favorite(): void
    {
        $userA    = User::factory()->create();
        $userB    = User::factory()->create();
        $someone  = User::factory()->create();

        $record = FavoriteAccount::create([
            'user_id'          => $userB->id,
            'favorite_user_id' => $someone->id,
        ]);

        $this->actingAs($userA)
            ->deleteJson("/api/favorites/{$record->id}")
            ->assertStatus(404);
    }

    // ─── Autenticação ─────────────────────────────────────────────────────────

    public function test_unauthenticated_user_cannot_access_favorites(): void
    {
        $this->getJson('/api/favorites')->assertStatus(401);
    }
}
