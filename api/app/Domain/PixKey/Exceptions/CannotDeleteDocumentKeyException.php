<?php

namespace App\Domain\PixKey\Exceptions;

use Exception;

class CannotDeleteDocumentKeyException extends Exception
{
    public function __construct()
    {
        parent::__construct('A chave Pix do tipo CPF/CNPJ não pode ser removida.');
    }
}
