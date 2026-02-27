<?php

declare(strict_types=1);

namespace App\Domain\Transaction\Repositories;

use App\Domain\Transaction\Models\Transaction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface TransactionRepositoryInterface
{
    public function findById(int $id): ?Transaction;

    public function findByUlid(string $ulid): ?Transaction;

    public function findByIdForUser(int $id, int $userId): ?Transaction;

    public function paginateForUser(int $userId, int $perPage = 15): LengthAwarePaginator;

    public function create(array $attributes): Transaction;

    public function update(Transaction $transaction, array $attributes): Transaction;
}
