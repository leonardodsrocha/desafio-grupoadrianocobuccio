<?php

declare(strict_types=1);

namespace App\Domain\Transaction\Repositories;

use App\Domain\Transaction\Models\Transaction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class TransactionRepository implements TransactionRepositoryInterface
{
    public function __construct(
        private readonly Transaction $model
    ) {}

    public function findById(int $id): ?Transaction
    {
        return $this->model->find($id);
    }

    public function findByUlid(string $ulid): ?Transaction
    {
        return $this->model->where('ulid', $ulid)->first();
    }

    public function findByIdForUser(int $id, int $userId): ?Transaction
    {
        return $this->model
            ->where('id', $id)
            ->where(function ($query) use ($userId) {
                $query->where('sender_id', $userId)
                      ->orWhere('recipient_id', $userId);
            })
            ->first();
    }

    public function paginateForUser(int $userId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->model
            ->with(['sender:id,name,email', 'recipient:id,name,email'])
            ->where(function ($query) use ($userId) {
                $query->where('sender_id', $userId)
                      ->orWhere('recipient_id', $userId);
            })
            ->latest()
            ->paginate($perPage);
    }

    public function create(array $attributes): Transaction
    {
        return $this->model->create($attributes);
    }

    public function update(Transaction $transaction, array $attributes): Transaction
    {
        $transaction->update($attributes);

        return $transaction->fresh();
    }
}
