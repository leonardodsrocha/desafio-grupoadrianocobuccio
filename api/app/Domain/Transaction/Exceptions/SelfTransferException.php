<?php

declare(strict_types=1);

namespace App\Domain\Transaction\Exceptions;

use RuntimeException;

final class SelfTransferException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Não é permitido realizar transferências para si mesmo.');
    }
}
