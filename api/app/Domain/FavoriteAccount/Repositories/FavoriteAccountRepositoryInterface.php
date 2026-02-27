<?php

declare(strict_types=1);

namespace App\Domain\FavoriteAccount\Repositories;

use App\Domain\FavoriteAccount\Models\FavoriteAccount;
use Illuminate\Support\Collection;

interface FavoriteAccountRepositoryInterface
{
    /** Lista todos os favoritos do usuário, eager-loading o usuário favoritado */
    public function allForUser(int $userId): Collection;

    /** Busca um favorito específico por id, garantindo que pertence ao usuário */
    public function findForUser(int $id, int $userId): ?FavoriteAccount;

    /** Verifica se já existe uma relação de favorito entre owner e favoriteUser */
    public function exists(int $userId, int $favoriteUserId): bool;

    public function create(array $attributes): FavoriteAccount;

    public function delete(FavoriteAccount $favorite): void;
}
