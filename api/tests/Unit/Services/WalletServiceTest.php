<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Domain\Transaction\DTOs\DepositDTO;
use App\Domain\Transaction\DTOs\TransferDTO;
use App\Domain\Transaction\Enums\TransactionStatus;
use App\Domain\Transaction\Enums\TransactionType;
use App\Domain\Transaction\Exceptions\InsufficientBalanceException;
use App\Domain\Transaction\Exceptions\RecipientNotFoundException;
use App\Domain\Transaction\Exceptions\SelfTransferException;
use App\Domain\Transaction\Exceptions\TransactionNotReversibleException;
use App\Domain\Transaction\Models\Transaction;
use App\Domain\Transaction\Repositories\TransactionRepositoryInterface;
use App\Domain\User\Repositories\UserRepositoryInterface;
use App\Models\User;
use App\Services\WalletService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;

class WalletServiceTest extends TestCase
{
    private UserRepositoryInterface&Mockery\MockInterface $userRepo;
    private TransactionRepositoryInterface&Mockery\MockInterface $transactionRepo;
    private WalletService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->userRepo        = Mockery::mock(UserRepositoryInterface::class);
        $this->transactionRepo = Mockery::mock(TransactionRepositoryInterface::class);
        $this->service         = new WalletService($this->userRepo, $this->transactionRepo);
    }

    // ─── Deposit ──────────────────────────────────────────────────────────────

    public function test_deposit_increases_user_balance(): void
    {
        $user = User::factory()->make(['id' => 1, 'balance' => 100.00]);

        DB::shouldReceive('transaction')->once()->andReturnUsing(fn ($cb) => $cb());

        $this->userRepo->shouldReceive('lockForUpdate')->with(1)->andReturn($user);
        $this->userRepo->shouldReceive('updateBalance')->with($user, 200.00)->once()->andReturn($user);

        $transaction = new Transaction([
            'ulid'         => (string) Str::ulid(),
            'type'         => TransactionType::DEPOSIT,
            'status'       => TransactionStatus::COMPLETED,
            'amount'       => 100.00,
            'recipient_id' => 1,
        ]);
        $transaction->id = 1;

        $this->transactionRepo->shouldReceive('create')->once()->andReturn($transaction);

        $dto    = new DepositDTO(userId: 1, amount: 100.00);
        $result = $this->service->deposit($dto);

        $this->assertEquals(TransactionType::DEPOSIT, $result->type);
        $this->assertEquals(TransactionStatus::COMPLETED, $result->status);
    }

    // ─── Transfer — self-transfer ─────────────────────────────────────────────

    public function test_transfer_throws_on_self_transfer(): void
    {
        $this->expectException(SelfTransferException::class);

        $user = User::factory()->make(['id' => 1, 'balance' => 500.00]);

        // O lookup pelo identificador retorna o próprio usuário → auto-transferência.
        $this->userRepo->shouldReceive('findByPixKey')
            ->with('own-pix-key')
            ->andReturn($user);

        $dto = new TransferDTO(
            senderId:             1,
            recipientIdentifier: 'own-pix-key',
            transferType:        'pix',
            amount:              50.00,
        );

        $this->service->transfer($dto);
    }

    // ─── Transfer — recipient not found ──────────────────────────────────────

    public function test_transfer_throws_when_recipient_not_found(): void
    {
        $this->expectException(RecipientNotFoundException::class);

        $this->userRepo->shouldReceive('findByPixKey')
            ->with('unknown-key')
            ->andReturn(null);

        $dto = new TransferDTO(
            senderId:             1,
            recipientIdentifier: 'unknown-key',
            transferType:        'pix',
            amount:              50.00,
        );

        $this->service->transfer($dto);
    }

    // ─── Transfer — saldo insuficiente ────────────────────────────────────────

    public function test_transfer_throws_when_insufficient_balance(): void
    {
        $this->expectException(InsufficientBalanceException::class);

        $sender    = User::factory()->make(['id' => 1, 'balance' => 10.00]);
        $recipient = User::factory()->make(['id' => 2, 'balance' => 0.00]);

        $this->userRepo->shouldReceive('findByPixKey')
            ->with('recipient-pix-key')
            ->andReturn($recipient);

        DB::shouldReceive('transaction')->once()->andReturnUsing(fn ($cb) => $cb());

        // IDs ordenados: 1, 2 → lockForUpdate(1) primeiro.
        $this->userRepo->shouldReceive('lockForUpdate')->with(1)->andReturn($sender);
        $this->userRepo->shouldReceive('lockForUpdate')->with(2)->andReturn($recipient);

        $dto = new TransferDTO(
            senderId:             1,
            recipientIdentifier: 'recipient-pix-key',
            transferType:        'pix',
            amount:              500.00,
        );

        $this->service->transfer($dto);
    }

    // ─── Transfer — fluxo completo ────────────────────────────────────────────

    public function test_pix_transfer_updates_both_balances(): void
    {
        $sender    = User::factory()->make(['id' => 1, 'balance' => 500.00]);
        $recipient = User::factory()->make(['id' => 2, 'balance' => 100.00]);

        $this->userRepo->shouldReceive('findByPixKey')
            ->with('recipient-pix-key')
            ->andReturn($recipient);

        DB::shouldReceive('transaction')->once()->andReturnUsing(fn ($cb) => $cb());

        // IDs ordenados: [1, 2] → lockForUpdate(1) primeiro.
        $this->userRepo->shouldReceive('lockForUpdate')->with(1)->andReturn($sender);
        $this->userRepo->shouldReceive('lockForUpdate')->with(2)->andReturn($recipient);
        $this->userRepo->shouldReceive('updateBalance')->with($sender, 400.00)->once()->andReturn($sender);
        $this->userRepo->shouldReceive('updateBalance')->with($recipient, 200.00)->once()->andReturn($recipient);

        $transaction = new Transaction([
            'ulid'         => (string) Str::ulid(),
            'type'         => TransactionType::TRANSFER,
            'status'       => TransactionStatus::COMPLETED,
            'amount'       => 100.00,
            'sender_id'    => 1,
            'recipient_id' => 2,
        ]);
        $transaction->id = 1;

        $this->transactionRepo->shouldReceive('create')->once()->andReturn($transaction);

        $dto    = new TransferDTO(
            senderId:             1,
            recipientIdentifier: 'recipient-pix-key',
            transferType:        'pix',
            amount:              100.00,
        );
        $result = $this->service->transfer($dto);

        $this->assertEquals(TransactionType::TRANSFER, $result->type);
    }

    // ─── Reversal ─────────────────────────────────────────────────────────────

    public function test_reversal_throws_when_transaction_not_reversible(): void
    {
        $this->expectException(TransactionNotReversibleException::class);

        $transaction = new Transaction([
            'status' => TransactionStatus::REVERSED,
        ]);
        $transaction->id = 5;

        $this->service->reverse($transaction, 1);
    }
}
