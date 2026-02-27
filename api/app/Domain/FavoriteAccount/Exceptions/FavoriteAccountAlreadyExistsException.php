<?php

declare(strict_types=1);

namespace App\Domain\FavoriteAccount\Exceptions;

use RuntimeException;

final class FavoriteAccountAlreadyExistsException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Esta conta já está na sua lista de favoritos.');
    }
}
