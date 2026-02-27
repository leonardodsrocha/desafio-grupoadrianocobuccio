<?php

declare(strict_types=1);

namespace App\Services;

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
use App\Events\TransactionCompleted;
use App\Events\TransactionReversed;
use App\Events\TransactionScheduled;
use App\Jobs\ProcessDocTedTransfer;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

final class WalletService
{
    public function __construct(
        private readonly UserRepositoryInterface        $userRepository,
        private readonly TransactionRepositoryInterface $transactionRepository,
    ) {}

    // ─── Deposit ─────────────────────────────────────────────────────────────

    public function deposit(DepositDTO $dto): Transaction
    {
        $transaction = DB::transaction(function () use ($dto): Transaction {
            /** @var User $user */
            $user = $this->userRepository->lockForUpdate($dto->userId);

            $currentBalance = $user->balance;
            $newBalance = round($currentBalance + $dto->amount, 2);

            $transaction = $this->transactionRepository->create([
                'type'         => TransactionType::DEPOSIT,
                'status'       => TransactionStatus::COMPLETED,
                'amount'       => $dto->amount,
                'description'  => $dto->description,
                'recipient_id' => $user->id,
                'metadata'     => [
                    'balance_before' => $currentBalance,
                    'balance_after'  => $newBalance,
                ],
            ]);

            $this->userRepository->updateBalance($user, $newBalance);

            Log::info('Deposit completed', [
                'transaction_id' => $transaction->id,
                'user_id'        => $user->id,
                'amount'         => $dto->amount,
            ]);

            return $transaction->load(['recipient:id,name,email']);
        });

        TransactionCompleted::dispatch($transaction);

        return $transaction;
    }

    // ─── Transfer ────────────────────────────────────────────────────────────

    public function transfer(TransferDTO $dto): Transaction
    {
        $recipient = match ($dto->transferType) {
            'pix'     => $this->userRepository->findByPixKey($dto->recipientIdentifier),
            'doc_ted' => $this->userRepository->findByAccountNumber($dto->recipientIdentifier),
            default   => null,
        };

        if ($recipient === null) {
            throw new RecipientNotFoundException($dto->recipientIdentifier);
        }

        if ($dto->senderId === $recipient->id) {
            throw new SelfTransferException();
        }

        return $dto->transferType === 'doc_ted'
            ? $this->transferDocTed($dto, $recipient)
            : $this->transferPix($dto, $recipient);
    }

    /**
     * PIX transfer: instant, both balances settled inside a single DB transaction.
     */
    private function transferPix(TransferDTO $dto, User $recipient): Transaction
    {
        $recipientId = $recipient->id;

        $transaction = DB::transaction(function () use ($dto, $recipientId): Transaction {
            $ids   = [$dto->senderId, $recipientId];
            sort($ids);
            $first  = $this->userRepository->lockForUpdate($ids[0]);
            $second = $this->userRepository->lockForUpdate($ids[1]);

            /** @var User $sender */
            $sender    = $first->id === $dto->senderId ? $first : $second;
            /** @var User $recipient */
            $recipient = $first->id === $recipientId ? $first : $second;

            if (!$sender->hasEnoughBalance($dto->amount)) {
                throw new InsufficientBalanceException($sender->balance, $dto->amount);
            }

            $senderBalanceBefore    = $sender->balance;
            $recipientBalanceBefore = $recipient->balance;
            $senderNewBalance       = round($senderBalanceBefore - $dto->amount, 2);
            $recipientNewBalance    = round($recipientBalanceBefore + $dto->amount, 2);

            $transaction = $this->transactionRepository->create([
                'type'         => TransactionType::TRANSFER,
                'status'       => TransactionStatus::COMPLETED,
                'amount'       => $dto->amount,
                'description'  => $dto->description,
                'sender_id'    => $sender->id,
                'recipient_id' => $recipient->id,
                'metadata'     => [
                    'transfer_type'            => 'pix',
                    'recipient_identifier'     => $dto->recipientIdentifier,
                    'sender_balance_before'    => $senderBalanceBefore,
                    'sender_balance_after'     => $senderNewBalance,
                    'recipient_balance_before' => $recipientBalanceBefore,
                    'recipient_balance_after'  => $recipientNewBalance,
                ],
            ]);

            $this->userRepository->updateBalance($sender, $senderNewBalance);
            $this->userRepository->updateBalance($recipient, $recipientNewBalance);

            Log::info('PIX transfer completed', [
                'transaction_id' => $transaction->id,
                'sender_id'      => $sender->id,
                'recipient_id'   => $recipient->id,
                'amount'         => $dto->amount,
            ]);

            return $transaction->load(['sender:id,name,email', 'recipient:id,name,email']);
        });

        TransactionCompleted::dispatch($transaction);

        return $transaction;
    }

    /**
     * DOC/TED transfer: sender is debited immediately; recipient is credited
     * after a configurable delay via a background job. The transaction is
     * created as PENDING and transitions to COMPLETED when the job runs.
     *
     * The processing delay is controlled entirely by config('wallet.doc_ted_delay_seconds').
     */
    private function transferDocTed(TransferDTO $dto, User $recipient): Transaction
    {
        $recipientId  = $recipient->id;
        $delaySeconds = (int) config('wallet.doc_ted_delay_seconds', 10);
        $scheduledAt  = now()->addSeconds($delaySeconds);

        $transaction = DB::transaction(function () use ($dto, $recipientId, $delaySeconds, $scheduledAt): Transaction {
            $sender = $this->userRepository->lockForUpdate($dto->senderId);

            if (!$sender->hasEnoughBalance($dto->amount)) {
                throw new InsufficientBalanceException($sender->balance, $dto->amount);
            }

            $senderBalanceBefore = $sender->balance;
            $senderNewBalance    = round($senderBalanceBefore - $dto->amount, 2);

            $transaction = $this->transactionRepository->create([
                'type'         => TransactionType::TRANSFER,
                'status'       => TransactionStatus::PENDING,
                'amount'       => $dto->amount,
                'description'  => $dto->description,
                'sender_id'    => $sender->id,
                'recipient_id' => $recipientId,
                'metadata'     => [
                    'transfer_type'         => 'doc_ted',
                    'recipient_identifier'  => $dto->recipientIdentifier,
                    'sender_balance_before' => $senderBalanceBefore,
                    'sender_balance_after'  => $senderNewBalance,
                    'delay_seconds'         => $delaySeconds,
                    'scheduled_at'          => $scheduledAt->toISOString(),
                ],
            ]);

            // Debita imediatamente para evitar duplo gasto durante o período pendente.
            $this->userRepository->updateBalance($sender, $senderNewBalance);

            return $transaction;
        });

        // Enfileirado fora da transação: só executa após o commit ser confirmado.
        ProcessDocTedTransfer::dispatch($transaction->id)->delay($scheduledAt);

        Log::info('DOC/TED transfer scheduled', [
            'transaction_id' => $transaction->id,
            'sender_id'      => $dto->senderId,
            'recipient_id'   => $recipientId,
            'amount'         => $dto->amount,
            'scheduled_at'   => $scheduledAt->toISOString(),
        ]);

        $transaction->load(['sender:id,name,email', 'recipient:id,name,email']);

        TransactionScheduled::dispatch($transaction);

        return $transaction;
    }

    // ─── Reversal ────────────────────────────────────────────────────────────

    public function reverse(Transaction $original, int $requestedByUserId): Transaction
    {
        if (!$original->isReversible()) {
            throw new TransactionNotReversibleException($original->id);
        }

        $reversal = DB::transaction(function () use ($original, $requestedByUserId): Transaction {
            $this->transactionRepository->update($original, [
                'status' => TransactionStatus::REVERSED,
            ]);

            $reversal = match ($original->type) {
                TransactionType::DEPOSIT  => $this->reverseDeposit($original),
                TransactionType::TRANSFER => $this->reverseTransfer($original),
                default                   => throw new TransactionNotReversibleException($original->id),
            };

            $this->transactionRepository->update($reversal, [
                'reversed_by_id' => $original->id,
            ]);

            Log::info('Transaction reversed', [
                'original_id'       => $original->id,
                'reversal_id'       => $reversal->id,
                'requested_by_user' => $requestedByUserId,
            ]);

            return $reversal->load(['sender:id,name,email', 'recipient:id,name,email']);
        });

        TransactionReversed::dispatch($reversal, $original);

        return $reversal;
    }

    // ─── Private helpers ─────────────────────────────────────────────────────

    private function reverseDeposit(Transaction $original): Transaction
    {
        $recipient = $this->userRepository->lockForUpdate($original->recipient_id);
        $newBalance = round($recipient->balance - $original->amount, 2);

        $reversal = $this->transactionRepository->create([
            'type'         => TransactionType::REVERSAL,
            'status'       => TransactionStatus::COMPLETED,
            'amount'       => $original->amount,
            'description'  => "Estorno: {$original->description}",
            'sender_id'    => $original->recipient_id,
            'metadata'     => ['original_transaction_id' => $original->id],
        ]);

        $this->userRepository->updateBalance($recipient, $newBalance);

        return $reversal;
    }

    private function reverseTransfer(Transaction $original): Transaction
    {
        $ids = [$original->sender_id, $original->recipient_id];
        sort($ids);
        $first  = $this->userRepository->lockForUpdate($ids[0]);
        $second = $this->userRepository->lockForUpdate($ids[1]);

        $sender    = $first->id === $original->sender_id ? $first : $second;
        $recipient = $first->id === $original->recipient_id ? $first : $second;

        $reversal = $this->transactionRepository->create([
            'type'         => TransactionType::REVERSAL,
            'status'       => TransactionStatus::COMPLETED,
            'amount'       => $original->amount,
            'description'  => "Estorno: {$original->description}",
            'sender_id'    => $original->recipient_id,
            'recipient_id' => $original->sender_id,
            'metadata'     => ['original_transaction_id' => $original->id],
        ]);

        $this->userRepository->updateBalance($sender, round($sender->balance + $original->amount, 2));
        $this->userRepository->updateBalance($recipient, round($recipient->balance - $original->amount, 2));

        return $reversal;
    }

    // ─── Queries ─────────────────────────────────────────────────────────────

    public function historyForUser(int $userId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->transactionRepository->paginateForUser($userId, $perPage);
    }

    public function getTransactionForUser(string $ulid, int $userId): ?Transaction
    {
        $transaction = $this->transactionRepository->findByUlid($ulid);

        if (!$transaction) {
            return null;
        }

        if ($transaction->sender_id !== $userId && $transaction->recipient_id !== $userId) {
            return null;
        }

        return $transaction->load(['sender:id,name,email', 'recipient:id,name,email']);
    }
}
