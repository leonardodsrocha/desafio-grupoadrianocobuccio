<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

final class EmailNotVerifiedException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Sua conta ainda não foi ativada. Verifique seu e-mail e clique no link de ativação.');
    }
}
