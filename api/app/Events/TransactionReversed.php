<?php

declare(strict_types=1);

namespace App\Events;

use App\Domain\Transaction\Models\Transaction;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired when a transaction is reversed (REVERSAL created).
 */
final class TransactionReversed
{
    use Dispatchable, SerializesModels;

    public function __construct(
        /** The newly created reversal transaction. */
        public readonly Transaction $reversal,
        /** The original transaction that was reversed. */
        public readonly Transaction $original,
    ) {}
}
