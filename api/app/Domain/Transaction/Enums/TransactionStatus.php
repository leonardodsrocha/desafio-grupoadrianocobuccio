<?php

declare(strict_types=1);

namespace App\Domain\Transaction\Enums;

enum TransactionStatus: string
{
    case PENDING   = 'pending';
    case COMPLETED = 'completed';
    case REVERSED  = 'reversed';
    case FAILED    = 'failed';

    public function label(): string
    {
        return match($this) {
            self::PENDING   => 'Pendente',
            self::COMPLETED => 'Concluída',
            self::REVERSED  => 'Estornada',
            self::FAILED    => 'Falhou',
        };
    }

    public function isReversible(): bool
    {
        return $this === self::COMPLETED;
    }
}
