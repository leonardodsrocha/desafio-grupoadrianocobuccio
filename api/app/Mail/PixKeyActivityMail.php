<?php

declare(strict_types=1);

namespace App\Mail;

use App\Domain\PixKey\Models\PixKey;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

final class PixKeyActivityMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  string $action  'created' | 'activated' | 'deactivated'
     */
    public function __construct(
        public readonly User   $user,
        public readonly PixKey $pixKey,
        public readonly string $action,
    ) {}

    public function envelope(): Envelope
    {
        $subject = match ($this->action) {
            'created'     => 'Chave PIX cadastrada — Carteira Digital',
            'activated'   => 'Chave PIX ativada — Carteira Digital',
            'deactivated' => 'Chave PIX desativada — Carteira Digital',
            default       => 'Atividade em Chave PIX — Carteira Digital',
        };

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.pix-key-activity',
        );
    }
}
