<?php

namespace App\Domain\PixKey\Exceptions;

use Exception;

class CannotDeleteEmailKeyException extends Exception
{
    public function __construct()
    {
        parent::__construct('A chave Pix do tipo e-mail não pode ser removida.');
    }
}
