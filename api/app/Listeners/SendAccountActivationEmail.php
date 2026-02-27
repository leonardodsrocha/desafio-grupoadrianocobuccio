<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\UserRegistered;
use App\Mail\AccountActivationMail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

final class SendAccountActivationEmail implements ShouldQueue
{
    use InteractsWithQueue;

    /** Processado em background para não bloquear a resposta HTTP. */
    public string $queue = 'default';

    public function handle(UserRegistered $event): void
    {
        $user = $event->user;

        // URL assinada válida por 24h; o navegador acessa a API que redireciona ao frontend após verificar.
        $verificationUrl = URL::temporarySignedRoute(
            'auth.verify-email',
            now()->addHours(24),
            ['id' => $user->id, 'hash' => sha1($user->email)],
        );

        Mail::to($user->email, $user->name)
            ->send(new AccountActivationMail($user, $verificationUrl));

        Log::info('Account activation email sent', ['user_id' => $user->id]);
    }

    public function failed(UserRegistered $event, \Throwable $exception): void
    {
        Log::error('Failed to send account activation email', [
            'user_id' => $event->user->id,
            'error'   => $exception->getMessage(),
        ]);
    }
}
