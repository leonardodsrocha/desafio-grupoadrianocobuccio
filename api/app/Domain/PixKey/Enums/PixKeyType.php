<?php

namespace App\Domain\PixKey\Enums;

enum PixKeyType: string
{
    case EMAIL    = 'email';
    case PHONE    = 'phone';
    case DOCUMENT = 'document';

    public function label(): string
    {
        return match($this) {
            self::EMAIL    => 'E-mail',
            self::PHONE    => 'Celular',
            self::DOCUMENT => 'CPF/CNPJ',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
