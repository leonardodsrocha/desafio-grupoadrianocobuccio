<?php

namespace App\Domain\PixKey\Repositories;

use App\Domain\PixKey\Models\PixKey;
use Illuminate\Support\Collection;

class PixKeyRepository implements PixKeyRepositoryInterface
{
    public function allForUser(int $userId): Collection
    {
        return PixKey::where('user_id', $userId)->orderBy('created_at')->get();
    }

    public function activeForUser(int $userId): Collection
    {
        return PixKey::where('user_id', $userId)->where('status', true)->get();
    }

    public function findById(int $id): ?PixKey
    {
        return PixKey::find($id);
    }

    public function findByIdAndUser(int $id, int $userId): ?PixKey
    {
        return PixKey::where('id', $id)->where('user_id', $userId)->first();
    }

    public function findByKey(string $key): ?PixKey
    {
        return PixKey::where('key', $key)->first();
    }

    public function existsForUserAndType(int $userId, string $type): bool
    {
        return PixKey::where('user_id', $userId)->where('type', $type)->exists();
    }

    public function create(array $attributes): PixKey
    {
        return PixKey::create($attributes);
    }

    public function toggleStatus(PixKey $pixKey): PixKey
    {
        $pixKey->update(['status' => !$pixKey->status]);
        return $pixKey->fresh();
    }

    public function delete(PixKey $pixKey): void
    {
        $pixKey->delete();
    }
}
