<?php

declare(strict_types=1);

namespace App\Domain\FavoriteAccount\Repositories;

use App\Domain\FavoriteAccount\Models\FavoriteAccount;
use Illuminate\Support\Collection;

class FavoriteAccountRepository implements FavoriteAccountRepositoryInterface
{
    public function __construct(
        private readonly FavoriteAccount $model
    ) {}

    public function allForUser(int $userId): Collection
    {
        return $this->model
            ->with([
                'favoriteUser:id,name,email,account_number,document',
                'favoriteUser.pixKeys' => fn ($q) => $q->where('status', true),
            ])
            ->where('user_id', $userId)
            ->orderBy('id')
            ->get();
    }

    public function findForUser(int $id, int $userId): ?FavoriteAccount
    {
        return $this->model
            ->with([
                'favoriteUser:id,name,email,account_number,document',
                'favoriteUser.pixKeys' => fn ($q) => $q->where('status', true),
            ])
            ->where('id', $id)
            ->where('user_id', $userId)
            ->first();
    }

    public function exists(int $userId, int $favoriteUserId): bool
    {
        return $this->model
            ->where('user_id', $userId)
            ->where('favorite_user_id', $favoriteUserId)
            ->exists();
    }

    public function create(array $attributes): FavoriteAccount
    {
        return $this->model->create($attributes);
    }

    public function delete(FavoriteAccount $favorite): void
    {
        $favorite->delete();
    }
}
