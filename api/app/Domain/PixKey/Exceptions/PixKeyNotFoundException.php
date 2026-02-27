<?php

namespace App\Domain\PixKey\Exceptions;

use Exception;

class PixKeyNotFoundException extends Exception
{
    public function __construct()
    {
        parent::__construct('Chave Pix não encontrada.');
    }
}
