<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\UserLoggedIn;
use App\Mail\LoginAlertMail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

final class SendLoginAlertEmail implements ShouldQueue
{
    use InteractsWithQueue;

    public string $queue = 'default';

    public function handle(UserLoggedIn $event): void
    {
        $user = $event->user;

        Mail::to($user->email, $user->name)
            ->send(new LoginAlertMail(
                user:      $user,
                ipAddress: $event->ipAddress,
                userAgent: $event->userAgent,
                loginAt:   now()->format('d/m/Y \à\s H:i:s'),
            ));

        Log::info('Login alert email sent', ['user_id' => $user->id]);
    }

    public function failed(UserLoggedIn $event, \Throwable $exception): void
    {
        Log::error('Failed to send login alert email', [
            'user_id' => $event->user->id,
            'error'   => $exception->getMessage(),
        ]);
    }
}
