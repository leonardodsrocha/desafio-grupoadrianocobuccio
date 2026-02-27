<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Domain\Transaction\Enums\TransactionStatus;
use App\Domain\Transaction\Models\Transaction;
use App\Domain\Transaction\Repositories\TransactionRepositoryInterface;
use App\Domain\User\Repositories\UserRepositoryInterface;
use App\Events\TransactionCompleted;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class ProcessDocTedTransfer implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Número de tentativas antes de marcar a transação como falha. */
    public int $tries = 3;

    public function __construct(
        public readonly int $transactionId,
    ) {}

    public function handle(
        TransactionRepositoryInterface $transactionRepository,
        UserRepositoryInterface        $userRepository,
    ): void {
        $transaction = $transactionRepository->findById($this->transactionId);

        // Ignora se o status já mudou (ex: cancelamento concorrente).
        if (!$transaction || $transaction->status !== TransactionStatus::PENDING) {
            Log::warning('ProcessDocTedTransfer: skipped', [
                'transaction_id' => $this->transactionId,
                'reason'         => $transaction ? "status={$transaction->status->value}" : 'not found',
            ]);
            return;
        }

        DB::transaction(function () use ($transaction, $transactionRepository, $userRepository): void {
            $recipient  = $userRepository->lockForUpdate($transaction->recipient_id);
            $newBalance = round($recipient->balance + (float) $transaction->amount, 2);

            $userRepository->updateBalance($recipient, $newBalance);

            $transactionRepository->update($transaction, [
                'status'   => TransactionStatus::COMPLETED,
                'metadata' => array_merge($transaction->metadata ?? [], [
                    'processed_at' => now()->toISOString(),
                ]),
            ]);
        });

        Log::info('ProcessDocTedTransfer: settled', [
            'transaction_id' => $transaction->id,
            'recipient_id'   => $transaction->recipient_id,
            'amount'         => $transaction->amount,
        ]);

        $transaction->load(['sender:id,name,email', 'recipient:id,name,email']);
        TransactionCompleted::dispatch($transaction);
    }

    /** Falha definitiva: marca como falha e estorna o valor ao remetente. */
    public function failed(\Throwable $exception): void
    {
        Log::error('ProcessDocTedTransfer: failed permanently', [
            'transaction_id' => $this->transactionId,
            'error'          => $exception->getMessage(),
        ]);

        $transaction = Transaction::find($this->transactionId);
        if ($transaction && $transaction->status === TransactionStatus::PENDING) {
            $transaction->update(['status' => TransactionStatus::FAILED]);

            $sender     = $transaction->sender;
            $newBalance = round($sender->balance + (float) $transaction->amount, 2);
            $sender->update(['balance' => $newBalance]);
        }
    }
}
