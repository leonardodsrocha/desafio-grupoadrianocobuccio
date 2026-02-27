<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\FavoriteAccount\DTOs\StoreFavoriteAccountDTO;
use App\Domain\FavoriteAccount\Exceptions\CannotFavoriteSelfException;
use App\Domain\FavoriteAccount\Exceptions\FavoriteAccountAlreadyExistsException;
use App\Domain\FavoriteAccount\Exceptions\FavoriteAccountNotFoundException;
use App\Domain\FavoriteAccount\Models\FavoriteAccount;
use App\Domain\FavoriteAccount\Repositories\FavoriteAccountRepositoryInterface;
use App\Domain\User\Repositories\UserRepositoryInterface;
use Illuminate\Support\Collection;

final class FavoriteAccountService
{
    public function __construct(
        private readonly FavoriteAccountRepositoryInterface $favoriteRepository,
        private readonly UserRepositoryInterface             $userRepository,
    ) {}

    // ─── List ─────────────────────────────────────────────────────────────────

    public function listForUser(int $userId): Collection
    {
        return $this->favoriteRepository->allForUser($userId);
    }

    // ─── Store ────────────────────────────────────────────────────────────────

    public function store(StoreFavoriteAccountDTO $dto): FavoriteAccount
    {
        if ($dto->userId === $dto->favoriteUserId) {
            throw new CannotFavoriteSelfException();
        }

        if ($this->favoriteRepository->exists($dto->userId, $dto->favoriteUserId)) {
            throw new FavoriteAccountAlreadyExistsException();
        }

        // Garante que o usuário a ser favoritado existe.
        $this->userRepository->findById($dto->favoriteUserId)
            ?? throw new \App\Domain\Transaction\Exceptions\RecipientNotFoundException((string) $dto->favoriteUserId);

        $favorite = $this->favoriteRepository->create([
            'user_id'          => $dto->userId,
            'favorite_user_id' => $dto->favoriteUserId,
        ]);

        return $favorite->load('favoriteUser:id,name,email,account_number,document');
    }

    // ─── Destroy ──────────────────────────────────────────────────────────────

    public function destroy(int $id, int $userId): void
    {
        $favorite = $this->favoriteRepository->findForUser($id, $userId)
            ?? throw new FavoriteAccountNotFoundException();

        $this->favoriteRepository->delete($favorite);
    }
}
