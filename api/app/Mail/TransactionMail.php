<?php

declare(strict_types=1);

namespace App\Mail;

use App\Domain\Transaction\Models\Transaction;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

final class TransactionMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  User        $notifiedUser  The user who will receive this email.
     * @param  Transaction $transaction   The relevant transaction (reversal or original).
     * @param  string      $role          'sender' | 'recipient' — this user's role in the transaction.
     * @param  string      $context       'completed' | 'scheduled' | 'reversal'
     */
    public function __construct(
        public readonly User        $notifiedUser,
        public readonly Transaction $transaction,
        public readonly string      $role,
        public readonly string      $context,
    ) {}

    public function envelope(): Envelope
    {
        $subject = match ($this->context) {
            'scheduled' => 'Transferência DOC/TED agendada — Carteira Digital',
            'reversal'  => 'Estorno realizado — Carteira Digital',
            default     => match ($this->transaction->type->value) {
                'deposit'  => 'Depósito recebido — Carteira Digital',
                default    => $this->role === 'sender'
                    ? 'Transferência enviada — Carteira Digital'
                    : 'Transferência recebida — Carteira Digital',
            },
        };

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.transaction',
        );
    }
}
