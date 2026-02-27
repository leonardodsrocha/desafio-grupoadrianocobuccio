<?php

namespace App\Domain\PixKey\DTOs;

use App\Domain\PixKey\Enums\PixKeyType;

class StorePixKeyDTO
{
    public function __construct(
        public readonly int        $userId,
        public readonly PixKeyType $type,
        public readonly string     $key,
    ) {}
}
