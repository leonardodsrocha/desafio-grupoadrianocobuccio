<?php

declare(strict_types=1);

namespace App\Providers;

use App\Events\PixKeyCreated;
use App\Events\PixKeyToggled;
use App\Events\TransactionCompleted;
use App\Events\TransactionReversed;
use App\Events\TransactionScheduled;
use App\Events\UserLoggedIn;
use App\Events\UserRegistered;
use App\Listeners\SendAccountActivationEmail;
use App\Listeners\SendLoginAlertEmail;
use App\Listeners\SendPixKeyActivityEmail;
use App\Listeners\SendTransactionNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

final class EventServiceProvider extends ServiceProvider
{
    /**
     * Mapeamento Evento → Listener.
     * Todos os listeners implementam ShouldQueue — e-mails são enviados de forma assíncrona.
     */
    protected $listen = [
        // ── Authentication ───────────────────────────────────────────────────
        UserRegistered::class => [
            SendAccountActivationEmail::class,
        ],

        UserLoggedIn::class => [
            SendLoginAlertEmail::class,
        ],

        // ── Transactions ─────────────────────────────────────────────────────
        TransactionCompleted::class => [
            SendTransactionNotification::class,
        ],

        TransactionScheduled::class => [
            SendTransactionNotification::class,
        ],

        TransactionReversed::class => [
            SendTransactionNotification::class,
        ],

        // ── PIX Keys ─────────────────────────────────────────────────────────
        PixKeyCreated::class => [
            SendPixKeyActivityEmail::class,
        ],

        PixKeyToggled::class => [
            SendPixKeyActivityEmail::class,
        ],
    ];

    public function boot(): void
    {
        //
    }
}
