<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Domain\Transaction\Models\Transaction;
use App\Events\TransactionCompleted;
use App\Events\TransactionReversed;
use App\Events\TransactionScheduled;
use App\Mail\TransactionMail;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

final class SendTransactionNotification implements ShouldQueue
{
    use InteractsWithQueue;

    public string $queue = 'default';

    public function handle(
        TransactionCompleted|TransactionScheduled|TransactionReversed $event,
    ): void {
        match (true) {
            $event instanceof TransactionCompleted  => $this->handleCompleted($event->transaction),
            $event instanceof TransactionScheduled  => $this->handleScheduled($event->transaction),
            $event instanceof TransactionReversed   => $this->handleReversed($event->reversal, $event->original),
        };
    }

    // ─── Handlers ────────────────────────────────────────────────────────────

    private function handleCompleted(Transaction $transaction): void
    {
        $type = $transaction->type->value;

        if ($type === 'deposit') {
            $recipient = $transaction->recipient ?? User::find($transaction->recipient_id);
            if ($recipient) {
                $this->send($recipient, $transaction, 'recipient', 'completed');
            }
            return;
        }

        // PIX ou DOC/TED liquidado: notifica remetente e destinatário.
        $sender    = $transaction->sender    ?? User::find($transaction->sender_id);
        $recipient = $transaction->recipient ?? User::find($transaction->recipient_id);

        if ($sender) {
            $this->send($sender, $transaction, 'sender', 'completed');
        }
        if ($recipient) {
            $this->send($recipient, $transaction, 'recipient', 'completed');
        }
    }

    private function handleScheduled(Transaction $transaction): void
    {
        // DOC/TED agendado: notifica apenas o remetente no momento do envio.
        $sender = $transaction->sender ?? User::find($transaction->sender_id);
        if ($sender) {
            $this->send($sender, $transaction, 'sender', 'scheduled');
        }
    }

    private function handleReversed(Transaction $reversal, Transaction $original): void
    {
        $originalSender    = $original->sender    ?? User::find($original->sender_id);
        $originalRecipient = $original->recipient ?? User::find($original->recipient_id);

        // Papéis invertidos no estorno: quem enviou originalmente recebe o crédito.
        if ($originalSender) {
            $this->send($originalSender, $reversal, 'recipient', 'reversal');
        }
        if ($originalRecipient) {
            $this->send($originalRecipient, $reversal, 'sender', 'reversal');
        }
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    private function send(User $user, Transaction $transaction, string $role, string $context): void
    {
        // Garante que as relações estejam carregadas para o template de e-mail.
        if (!$transaction->relationLoaded('sender')) {
            $transaction->load(['sender:id,name,email', 'recipient:id,name,email']);
        }

        Mail::to($user->email, $user->name)
            ->send(new TransactionMail($user, $transaction, $role, $context));

        Log::info('Transaction email sent', [
            'user_id'        => $user->id,
            'transaction_id' => $transaction->id,
            'context'        => $context,
            'role'           => $role,
        ]);
    }

    public function failed(
        TransactionCompleted|TransactionScheduled|TransactionReversed $event,
        \Throwable $exception,
    ): void {
        Log::error('Failed to send transaction email', [
            'event' => get_class($event),
            'error' => $exception->getMessage(),
        ]);
    }
}
