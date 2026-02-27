<?php

declare(strict_types=1);

namespace App\Domain\FavoriteAccount\Exceptions;

use RuntimeException;

final class FavoriteAccountNotFoundException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Conta favorita não encontrada.');
    }
}
