<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Domain\PixKey\Models\PixKey;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    // ─── Conta do usuário ─────────────────────────────────────────────────────

    public function test_account_endpoint_returns_authenticated_user_data(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson('/api/user/account')
            ->assertOk()
            ->assertJsonPath('data.email', $user->email);
    }

    public function test_account_endpoint_requires_authentication(): void
    {
        $this->getJson('/api/user/account')->assertStatus(401);
    }

    // ─── Lookup por número de conta ───────────────────────────────────────────

    public function test_lookup_by_account_number_returns_recipient(): void
    {
        $requester = User::factory()->create();
        $recipient = User::factory()->create(['account_number' => '123456-7']);

        $this->actingAs($requester)
            ->getJson('/api/user/lookup?type=doc_ted&q=123456-7')
            ->assertOk()
            ->assertJsonPath('data.id', $recipient->id)
            ->assertJsonPath('data.account_number', '123456-7');
    }

    public function test_lookup_does_not_return_self(): void
    {
        $user = User::factory()->create(['account_number' => '111111-1']);

        $this->actingAs($user)
            ->getJson('/api/user/lookup?type=doc_ted&q=111111-1')
            ->assertOk()
            ->assertJsonPath('data', null);
    }

    public function test_lookup_returns_null_for_nonexistent_account_number(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson('/api/user/lookup?type=doc_ted&q=000000-0')
            ->assertOk()
            ->assertJsonPath('data', null);
    }

    public function test_lookup_returns_null_when_query_is_empty(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson('/api/user/lookup?type=doc_ted&q=')
            ->assertOk()
            ->assertJsonPath('data', null);
    }

    // ─── Lookup por chave Pix ─────────────────────────────────────────────────

    public function test_lookup_by_pix_key_returns_recipient(): void
    {
        $requester = User::factory()->create();
        $recipient = User::factory()->create();

        PixKey::create([
            'user_id' => $recipient->id,
            'type'    => 'phone',
            'key'     => '11999990000',
            'status'  => true,
        ]);

        $this->actingAs($requester)
            ->getJson('/api/user/lookup?type=pix&q=11999990000')
            ->assertOk()
            ->assertJsonPath('data.id', $recipient->id);
    }

    public function test_lookup_by_unknown_type_returns_null(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson('/api/user/lookup?type=invalid&q=anything')
            ->assertOk()
            ->assertJsonPath('data', null);
    }
}
