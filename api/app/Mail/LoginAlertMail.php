<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

final class LoginAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly User   $user,
        public readonly string $ipAddress,
        public readonly string $userAgent,
        public readonly string $loginAt,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Novo acesso à sua conta — Carteira Digital',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.login-alert',
        );
    }
}
