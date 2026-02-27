<?php

declare(strict_types=1);

namespace App\Domain\User\Repositories;

use App\Models\User;

interface UserRepositoryInterface
{
    public function findById(int $id): ?User;

    public function findByEmail(string $email): ?User;

    public function findByAccountNumber(string $accountNumber): ?User;

    /**
     * Find a user by PIX key: looks up pix_keys table for an active key matching the given value.
     */
    public function findByPixKey(string $pixKey): ?User;

    public function create(array $attributes): User;

    public function updateBalance(User $user, float $newBalance): User;

    public function lockForUpdate(int $id): ?User;
}
