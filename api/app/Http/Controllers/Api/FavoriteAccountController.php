<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Domain\FavoriteAccount\DTOs\StoreFavoriteAccountDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\FavoriteAccount\StoreFavoriteAccountRequest;
use App\Http\Resources\FavoriteAccountResource;
use App\Services\FavoriteAccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FavoriteAccountController extends Controller
{
    public function __construct(
        private readonly FavoriteAccountService $favoriteService,
    ) {}

    /**
     * GET /api/favorites
     * Lista os favoritos do usuário autenticado.
     */
    public function index(Request $request): JsonResponse
    {
        $favorites = $this->favoriteService->listForUser($request->user()->id);

        return response()->json([
            'data' => FavoriteAccountResource::collection($favorites),
        ]);
    }

    /**
     * POST /api/favorites
     * Adiciona uma conta à lista de favoritos.
     */
    public function store(StoreFavoriteAccountRequest $request): JsonResponse
    {
        $dto      = StoreFavoriteAccountDTO::fromArray($request->validated(), $request->user()->id);
        $favorite = $this->favoriteService->store($dto);

        return response()->json([
            'message' => 'Conta adicionada aos favoritos.',
            'data'    => new FavoriteAccountResource($favorite),
        ], 201);
    }

    /**
     * DELETE /api/favorites/{id}
     * Remove uma conta da lista de favoritos.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->favoriteService->destroy($id, $request->user()->id);

        return response()->json(['message' => 'Conta removida dos favoritos.']);
    }
}
