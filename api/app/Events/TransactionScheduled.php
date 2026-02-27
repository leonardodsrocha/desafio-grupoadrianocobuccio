<?php

declare(strict_types=1);

namespace App\Events;

use App\Domain\Transaction\Models\Transaction;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired when a DOC/TED is scheduled (PENDING status).
 * Notifies the sender that payment will be processed later.
 */
final class TransactionScheduled
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Transaction $transaction,
    ) {}
}
