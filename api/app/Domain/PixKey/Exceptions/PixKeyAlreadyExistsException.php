<?php

namespace App\Domain\PixKey\Exceptions;

use Exception;

class PixKeyAlreadyExistsException extends Exception
{
    public function __construct(string $type)
    {
        parent::__construct("Você já possui uma chave Pix do tipo \"{$type}\" cadastrada.");
    }
}
