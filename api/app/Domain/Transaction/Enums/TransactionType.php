<?php

declare(strict_types=1);

namespace App\Domain\Transaction\Enums;

enum TransactionType: string
{
    case DEPOSIT  = 'deposit';
    case TRANSFER = 'transfer';
    case REVERSAL = 'reversal';

    public function label(): string
    {
        return match($this) {
            self::DEPOSIT  => 'Depósito',
            self::TRANSFER => 'Transferência',
            self::REVERSAL => 'Estorno',
        };
    }
}
