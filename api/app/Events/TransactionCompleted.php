<?php

declare(strict_types=1);

namespace App\Events;

use App\Domain\Transaction\Models\Transaction;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired when a transaction reaches COMPLETED status.
 * Used for: instant PIX, DOC/TED after settlement, deposits.
 */
final class TransactionCompleted
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Transaction $transaction,
    ) {}
}
