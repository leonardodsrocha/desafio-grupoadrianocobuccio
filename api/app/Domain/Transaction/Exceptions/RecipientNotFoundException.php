<?php

declare(strict_types=1);

namespace App\Domain\Transaction\Exceptions;

use RuntimeException;

final class RecipientNotFoundException extends RuntimeException
{
    public function __construct(string $identifier)
    {
        parent::__construct("Destinatário não encontrado para o identificador: {$identifier}");
    }
}
