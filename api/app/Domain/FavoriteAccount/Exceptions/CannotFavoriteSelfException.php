<?php

declare(strict_types=1);

namespace App\Domain\FavoriteAccount\Exceptions;

use RuntimeException;

final class CannotFavoriteSelfException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Você não pode adicionar sua própria conta aos favoritos.');
    }
}
