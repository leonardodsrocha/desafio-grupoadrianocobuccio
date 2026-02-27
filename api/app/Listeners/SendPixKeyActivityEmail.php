<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\PixKeyCreated;
use App\Events\PixKeyToggled;
use App\Mail\PixKeyActivityMail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

final class SendPixKeyActivityEmail implements ShouldQueue
{
    use InteractsWithQueue;

    public string $queue = 'default';

    public function handle(PixKeyCreated|PixKeyToggled $event): void
    {
        $action = match (true) {
            $event instanceof PixKeyCreated => 'created',
            $event->activated               => 'activated',
            default                         => 'deactivated',
        };

        Mail::to($event->user->email, $event->user->name)
            ->send(new PixKeyActivityMail($event->user, $event->pixKey, $action));

        Log::info('Pix key activity email sent', [
            'user_id'    => $event->user->id,
            'pix_key_id' => $event->pixKey->id,
            'action'     => $action,
        ]);
    }

    public function failed(PixKeyCreated|PixKeyToggled $event, \Throwable $exception): void
    {
        Log::error('Failed to send pix key activity email', [
            'user_id' => $event->user->id,
            'error'   => $exception->getMessage(),
        ]);
    }
}
