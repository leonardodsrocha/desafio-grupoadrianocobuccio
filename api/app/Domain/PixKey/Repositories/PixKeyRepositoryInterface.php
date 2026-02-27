<?php

namespace App\Domain\PixKey\Repositories;

use App\Domain\PixKey\Models\PixKey;
use Illuminate\Support\Collection;

interface PixKeyRepositoryInterface
{
    public function allForUser(int $userId): Collection;

    public function activeForUser(int $userId): Collection;

    public function findById(int $id): ?PixKey;

    public function findByIdAndUser(int $id, int $userId): ?PixKey;

    public function findByKey(string $key): ?PixKey;

    public function existsForUserAndType(int $userId, string $type): bool;

    public function create(array $attributes): PixKey;

    public function toggleStatus(PixKey $pixKey): PixKey;

    public function delete(PixKey $pixKey): void;
}
