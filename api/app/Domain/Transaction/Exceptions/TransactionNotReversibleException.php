<?php

declare(strict_types=1);

namespace App\Domain\Transaction\Exceptions;

use RuntimeException;

final class TransactionNotReversibleException extends RuntimeException
{
    public function __construct(int $transactionId)
    {
        parent::__construct(
            "A transação #{$transactionId} não pode ser estornada. Ela já foi estornada ou não está concluída."
        );
    }
}
