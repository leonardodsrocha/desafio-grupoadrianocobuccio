<?php

declare(strict_types=1);

namespace App\Domain\Transaction\Exceptions;

use RuntimeException;

final class InsufficientBalanceException extends RuntimeException
{
    public function __construct(float $available, float $requested)
    {
        parent::__construct(
            sprintf(
                'Saldo insuficiente. Disponível: R$ %.2f | Solicitado: R$ %.2f',
                $available,
                $requested
            )
        );
    }
}
