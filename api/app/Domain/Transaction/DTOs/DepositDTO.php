<?php

declare(strict_types=1);

namespace App\Domain\Transaction\DTOs;

use App\Domain\Transaction\Enums\TransactionType;

final class DepositDTO
{
    public function __construct(
        public readonly int   $userId,
        public readonly float $amount,
        public readonly string $description = 'Depósito',
    ) {}

    public function type(): TransactionType
    {
        return TransactionType::DEPOSIT;
    }

    public static function fromArray(array $data, int $userId): self
    {
        return new self(
            userId:      $userId,
            amount:      (float) $data['amount'],
            description: $data['description'] ?? 'Depósito',
        );
    }
}
