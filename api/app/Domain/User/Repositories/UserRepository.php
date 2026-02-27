<?php

declare(strict_types=1);

namespace App\Domain\User\Repositories;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class UserRepository implements UserRepositoryInterface
{
    public function __construct(
        private readonly User $model
    ) {}

    public function findById(int $id): ?User
    {
        return $this->model->find($id);
    }

    public function findByEmail(string $email): ?User
    {
        return $this->model->where('email', $email)->first();
    }

    public function findByAccountNumber(string $accountNumber): ?User
    {
        return $this->model->where('account_number', $accountNumber)->first();
    }

    public function findByPixKey(string $pixKey): ?User
    {
        // Normaliza: e-mail em minúsculas, demais tipos apenas dígitos.
        $normalized = filter_var($pixKey, FILTER_VALIDATE_EMAIL)
            ? strtolower(trim($pixKey))
            : preg_replace('/\D/', '', $pixKey);

        return $this->model
            ->whereHas('pixKeys', function (Builder $q) use ($normalized): void {
                $q->where('key', $normalized)->where('status', true);
            })
            ->first();
    }

    public function create(array $attributes): User
    {
        return $this->model->create($attributes);
    }

    public function updateBalance(User $user, float $newBalance): User
    {
        $user->update(['balance' => $newBalance]);

        return $user->fresh();
    }

    /**
     * Lock the user row for UPDATE inside a DB transaction.
     */
    public function lockForUpdate(int $id): ?User
    {
        return $this->model->lockForUpdate()->find($id);
    }
}
