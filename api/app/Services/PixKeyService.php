<?php

namespace App\Services;

use App\Domain\PixKey\DTOs\StorePixKeyDTO;
use App\Domain\PixKey\Enums\PixKeyType;
use App\Domain\PixKey\Exceptions\CannotDeleteDocumentKeyException;
use App\Domain\PixKey\Exceptions\CannotDeleteEmailKeyException;
use App\Domain\PixKey\Exceptions\PixKeyAlreadyExistsException;
use App\Domain\PixKey\Exceptions\PixKeyNotFoundException;
use App\Domain\PixKey\Models\PixKey;
use App\Domain\PixKey\Repositories\PixKeyRepositoryInterface;
use App\Models\User;
use Illuminate\Support\Collection;

class PixKeyService
{
    public function __construct(
        private readonly PixKeyRepositoryInterface $pixKeyRepository,
    ) {}

    /**
     * List all pix keys for the authenticated user.
     */
    public function listForUser(int $userId): Collection
    {
        return $this->pixKeyRepository->allForUser($userId);
    }

    /**
     * Store a new pix key after normalizing and validating.
     *
     * @throws PixKeyAlreadyExistsException
     */
    public function store(StorePixKeyDTO $dto): PixKey
    {
        $normalized = $this->normalizeKey($dto->type, $dto->key);

        if ($this->pixKeyRepository->existsForUserAndType($dto->userId, $dto->type->value)) {
            throw new PixKeyAlreadyExistsException($dto->type->label());
        }

        return $this->pixKeyRepository->create([
            'user_id' => $dto->userId,
            'type'    => $dto->type->value,
            'key'     => $normalized,
            'status'  => true,
        ]);
    }

    /**
     * Auto-create an email pix key when a user registers.
     */
    public function createEmailKey(User $user): PixKey
    {
        // Idempotente: ignora se já existir.
        if ($this->pixKeyRepository->existsForUserAndType($user->id, PixKeyType::EMAIL->value)) {
            return $this->pixKeyRepository
                ->allForUser($user->id)
                ->firstWhere('type', PixKeyType::EMAIL);
        }

        return $this->pixKeyRepository->create([
            'user_id' => $user->id,
            'type'    => PixKeyType::EMAIL->value,
            'key'     => strtolower($user->email),
            'status'  => true,
        ]);
    }

    /**
     * Auto-create a document pix key when a user registers.
     * Immutable: can only be toggled, never deleted.
     */
    public function createDocumentKey(User $user): ?PixKey
    {
        if (empty($user->document)) {
            return null;
        }

        // Idempotente: ignora se já existir.
        if ($this->pixKeyRepository->existsForUserAndType($user->id, PixKeyType::DOCUMENT->value)) {
            return $this->pixKeyRepository
                ->allForUser($user->id)
                ->firstWhere('type', PixKeyType::DOCUMENT);
        }

        return $this->pixKeyRepository->create([
            'user_id' => $user->id,
            'type'    => PixKeyType::DOCUMENT->value,
            'key'     => preg_replace('/\D/', '', $user->document),
            'status'  => true,
        ]);
    }

    /**
     * Toggle the active/inactive status of a pix key.
     *
     * @throws PixKeyNotFoundException
     */
    public function toggle(int $id, int $userId): PixKey
    {
        $pixKey = $this->pixKeyRepository->findByIdAndUser($id, $userId);

        if (!$pixKey) {
            throw new PixKeyNotFoundException();
        }

        return $this->pixKeyRepository->toggleStatus($pixKey);
    }

    /**
     * Delete a pix key. Email keys cannot be deleted.
     *
     * @throws PixKeyNotFoundException
     * @throws CannotDeleteEmailKeyException
     */
    public function destroy(int $id, int $userId): void
    {
        $pixKey = $this->pixKeyRepository->findByIdAndUser($id, $userId);

        if (!$pixKey) {
            throw new PixKeyNotFoundException();
        }

        if ($pixKey->isEmail()) {
            throw new CannotDeleteEmailKeyException();
        }

        if ($pixKey->isDocument()) {
            throw new CannotDeleteDocumentKeyException();
        }

        $this->pixKeyRepository->delete($pixKey);
    }

    /**
     * Normalize a pix key according to its type.
     *  - email    → lowercase as-is
     *  - phone    → digits only
     *  - document → digits only
     */
    private function normalizeKey(PixKeyType $type, string $key): string
    {
        return match($type) {
            PixKeyType::EMAIL    => strtolower(trim($key)),
            PixKeyType::PHONE,
            PixKeyType::DOCUMENT => preg_replace('/\D/', '', $key),
        };
    }
}
