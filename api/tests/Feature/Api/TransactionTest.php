<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Domain\PixKey\Models\PixKey;
use App\Domain\Transaction\Enums\TransactionStatus;
use App\Domain\Transaction\Enums\TransactionType;
use App\Domain\Transaction\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TransactionTest extends TestCase
{
    use RefreshDatabase;

    // ─── Deposit ──────────────────────────────────────────────────────────────

    public function test_user_can_deposit(): void
    {
        $user = User::factory()->withBalance(0)->create();

        $response = $this->actingAs($user)->postJson('/api/transactions/deposit', [
            'amount'      => 200.00,
            'description' => 'Salário',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.type', 'deposit')
            ->assertJsonPath('data.amount', '200.00');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'balance' => 200.00]);
    }

    public function test_deposit_validation_rejects_zero_amount(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/transactions/deposit', ['amount' => 0])
            ->assertStatus(422);
    }

    public function test_deposit_requires_authentication(): void
    {
        $this->postJson('/api/transactions/deposit', ['amount' => 100])
            ->assertStatus(401);
    }

    // ─── Transfer via PIX ─────────────────────────────────────────────────────

    public function test_user_can_transfer_via_pix(): void
    {
        $sender    = User::factory()->withBalance(500)->create();
        $recipient = User::factory()->withBalance(0)->create();

        PixKey::create([
            'user_id' => $recipient->id,
            'type'    => 'phone',
            'key'     => '11999990001',
            'status'  => true,
        ]);

        $response = $this->actingAs($sender)->postJson('/api/transactions/transfer', [
            'transfer_type'     => 'pix',
            'recipient_pix_key' => '11999990001',
            'amount'            => 150.00,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.type', 'transfer')
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.amount', '150.00');

        $this->assertDatabaseHas('users', ['id' => $sender->id,    'balance' => 350.00]);
        $this->assertDatabaseHas('users', ['id' => $recipient->id, 'balance' => 150.00]);
    }

    public function test_user_can_transfer_via_doc_ted(): void
    {
        $sender    = User::factory()->withBalance(500)->create();
        $recipient = User::factory()->withBalance(0)->create();

        $response = $this->actingAs($sender)->postJson('/api/transactions/transfer', [
            'transfer_type'    => 'doc_ted',
            'recipient_account' => $recipient->account_number,
            'amount'           => 100.00,
        ]);

        // DOC/TED debita imediatamente mas processa como job síncrono
        $response->assertStatus(201)
            ->assertJsonPath('data.type', 'transfer');

        $this->assertDatabaseHas('users', ['id' => $sender->id, 'balance' => 400.00]);
    }

    public function test_transfer_fails_when_insufficient_balance(): void
    {
        $sender    = User::factory()->withBalance(10)->create();
        $recipient = User::factory()->withBalance(0)->create();

        PixKey::create([
            'user_id' => $recipient->id,
            'type'    => 'phone',
            'key'     => '11999990002',
            'status'  => true,
        ]);

        $this->actingAs($sender)->postJson('/api/transactions/transfer', [
            'transfer_type'     => 'pix',
            'recipient_pix_key' => '11999990002',
            'amount'            => 500.00,
        ])->assertStatus(422);
    }

    public function test_transfer_to_self_via_pix_is_rejected(): void
    {
        $user = User::factory()->withBalance(500)->create();

        PixKey::create([
            'user_id' => $user->id,
            'type'    => 'phone',
            'key'     => '11999990003',
            'status'  => true,
        ]);

        $this->actingAs($user)->postJson('/api/transactions/transfer', [
            'transfer_type'     => 'pix',
            'recipient_pix_key' => '11999990003',
            'amount'            => 50.00,
        ])->assertStatus(422);
    }

    public function test_transfer_to_nonexistent_pix_key_returns_404(): void
    {
        $user = User::factory()->withBalance(500)->create();

        $this->actingAs($user)->postJson('/api/transactions/transfer', [
            'transfer_type'     => 'pix',
            'recipient_pix_key' => '11000000000',
            'amount'            => 50.00,
        ])->assertStatus(404);
    }

    public function test_transfer_requires_authentication(): void
    {
        $this->postJson('/api/transactions/transfer', [
            'transfer_type'     => 'pix',
            'recipient_pix_key' => '11999990000',
            'amount'            => 50.00,
        ])->assertStatus(401);
    }

    public function test_transfer_validation_rejects_missing_type(): void
    {
        $user = User::factory()->withBalance(500)->create();

        $this->actingAs($user)->postJson('/api/transactions/transfer', [
            'recipient_pix_key' => '11999990000',
            'amount'            => 50.00,
        ])->assertStatus(422);
    }

    // ─── Listing ──────────────────────────────────────────────────────────────

    public function test_user_can_list_own_transactions(): void
    {
        $user = User::factory()->create();

        Transaction::factory(3)->create([
            'recipient_id' => $user->id,
            'type'         => TransactionType::DEPOSIT,
            'status'       => TransactionStatus::COMPLETED,
        ]);

        $this->actingAs($user)->getJson('/api/transactions')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta']);
    }

    public function test_user_cannot_see_other_users_transactions(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        Transaction::factory(2)->create([
            'recipient_id' => $userB->id,
            'type'         => TransactionType::DEPOSIT,
            'status'       => TransactionStatus::COMPLETED,
        ]);

        $response = $this->actingAs($userA)->getJson('/api/transactions');

        $response->assertOk();
        $this->assertCount(0, $response->json('data'));
    }

    public function test_list_transactions_requires_authentication(): void
    {
        $this->getJson('/api/transactions')->assertStatus(401);
    }

    // ─── Reversal ─────────────────────────────────────────────────────────────

    public function test_user_can_reverse_a_deposit(): void
    {
        $user = User::factory()->withBalance(200)->create();

        $transaction = Transaction::factory()->create([
            'ulid'         => (string) Str::ulid(),
            'type'         => TransactionType::DEPOSIT,
            'status'       => TransactionStatus::COMPLETED,
            'amount'       => 200.00,
            'recipient_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->postJson("/api/transactions/{$transaction->ulid}/reverse")
            ->assertOk()
            ->assertJsonPath('data.type', 'reversal');

        $this->assertDatabaseHas('transactions', [
            'id'     => $transaction->id,
            'status' => TransactionStatus::REVERSED->value,
        ]);
    }

    public function test_already_reversed_transaction_cannot_be_reversed_again(): void
    {
        $user = User::factory()->withBalance(0)->create();

        $transaction = Transaction::factory()->create([
            'ulid'         => (string) Str::ulid(),
            'type'         => TransactionType::DEPOSIT,
            'status'       => TransactionStatus::REVERSED,
            'amount'       => 100.00,
            'recipient_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->postJson("/api/transactions/{$transaction->ulid}/reverse")
            ->assertStatus(422);
    }

    public function test_reversal_requires_authentication(): void
    {
        $this->postJson('/api/transactions/some-ulid/reverse')
            ->assertStatus(401);
    }
}
