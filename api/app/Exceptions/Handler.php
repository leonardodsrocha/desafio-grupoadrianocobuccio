<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Domain\FavoriteAccount\Exceptions\CannotFavoriteSelfException;
use App\Domain\FavoriteAccount\Exceptions\FavoriteAccountAlreadyExistsException;
use App\Domain\FavoriteAccount\Exceptions\FavoriteAccountNotFoundException;
use App\Domain\PixKey\Exceptions\CannotDeleteDocumentKeyException;
use App\Domain\PixKey\Exceptions\CannotDeleteEmailKeyException;
use App\Domain\PixKey\Exceptions\PixKeyAlreadyExistsException;
use App\Domain\PixKey\Exceptions\PixKeyNotFoundException;
use App\Domain\Transaction\Exceptions\InsufficientBalanceException;
use App\Domain\Transaction\Exceptions\RecipientNotFoundException;
use App\Domain\Transaction\Exceptions\SelfTransferException;
use App\Domain\Transaction\Exceptions\TransactionNotReversibleException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    public function render($request, Throwable $e): mixed
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return $this->handleApiException($e);
        }

        return parent::render($request, $e);
    }

    private function handleApiException(Throwable $e): JsonResponse
    {
        return match (true) {
            $e instanceof ValidationException              => $this->validationResponse($e),
            $e instanceof AuthenticationException         => $this->apiJson('Não autenticado.', 401),
            $e instanceof InsufficientBalanceException,
            $e instanceof SelfTransferException,
            $e instanceof TransactionNotReversibleException,
            $e instanceof FavoriteAccountAlreadyExistsException,
            $e instanceof CannotFavoriteSelfException,
            $e instanceof PixKeyAlreadyExistsException,
            $e instanceof CannotDeleteEmailKeyException,
            $e instanceof CannotDeleteDocumentKeyException      => $this->apiJson($e->getMessage(), 422),
            $e instanceof RecipientNotFoundException,
            $e instanceof FavoriteAccountNotFoundException,
            $e instanceof PixKeyNotFoundException                => $this->apiJson($e->getMessage(), 404),
            $e instanceof HttpException                   => $this->apiJson($e->getMessage() ?: 'Erro HTTP.', $e->getStatusCode()),
            default => $this->apiJson(
                config('app.debug') ? $e->getMessage() : 'Erro interno do servidor.',
                500
            ),
        };
    }

    private function validationResponse(ValidationException $e): JsonResponse
    {
        return response()->json([
            'message' => 'Dados inválidos.',
            'errors'  => $e->errors(),
        ], 422);
    }

    private function apiJson(string $message, int $status): JsonResponse
    {
        return response()->json(['message' => $message], $status);
    }
}
