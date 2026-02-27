<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\PixKey\DTOs\StorePixKeyDTO;
use App\Domain\PixKey\Enums\PixKeyType;
use App\Domain\User\Repositories\UserRepositoryInterface;
use App\Events\UserLoggedIn;
use App\Events\UserRegistered;
use App\Exceptions\EmailNotVerifiedException;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Hash;

final class AuthService
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly PixKeyService           $pixKeyService,
    ) {}

    public function register(array $data): array
    {
        $document = isset($data['document'])
            ? preg_replace('/\D/', '', $data['document'])
            : null;

        $user = $this->userRepository->create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => Hash::make($data['password']),
            'balance'  => 0.00,
            'document' => $document,
        ]);

        $this->pixKeyService->createEmailKey($user);
        $this->pixKeyService->createDocumentKey($user);

        if (!empty($data['phone'])) {
            $this->pixKeyService->store(new StorePixKeyDTO(
                userId: $user->id,
                type:   PixKeyType::PHONE,
                key:    $data['phone'],
            ));
        }

        // Sem token na resposta — o login só é permitido após verificação de e-mail.
        UserRegistered::dispatch($user);

        return compact('user');
    }

    public function login(array $credentials, string $ipAddress = '', string $userAgent = ''): array
    {
        $user = $this->userRepository->findByEmail($credentials['email']);

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            throw new AuthenticationException('Credenciais inválidas.');
        }

        if (!$user->hasVerifiedEmail()) {
            throw new EmailNotVerifiedException();
        }

        // Sessão única: revoga tokens anteriores ao fazer login.
        $user->tokens()->delete();

        $token = $user->createToken('api-token')->plainTextToken;

        UserLoggedIn::dispatch($user, $ipAddress, $userAgent);

        return compact('user', 'token');
    }

    public function logout(User $user): void
    {
        $user->currentAccessToken()->delete();
    }
}
