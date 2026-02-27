<?php

declare(strict_types=1);

namespace App\Domain\FavoriteAccount\DTOs;

final class StoreFavoriteAccountDTO
{
    public function __construct(
        public readonly int $userId,
        public readonly int $favoriteUserId,
    ) {}

    public static function fromArray(array $data, int $userId): self
    {
        return new self(
            userId:         $userId,
            favoriteUserId: (int) $data['favorite_user_id'],
        );
    }
}
