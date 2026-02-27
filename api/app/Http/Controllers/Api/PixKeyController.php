<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Domain\PixKey\DTOs\StorePixKeyDTO;
use App\Domain\PixKey\Enums\PixKeyType;
use App\Events\PixKeyCreated;
use App\Events\PixKeyToggled;
use App\Http\Requests\PixKey\StorePixKeyRequest;
use App\Http\Resources\PixKeyResource;
use App\Services\PixKeyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class PixKeyController extends Controller
{
    public function __construct(
        private readonly PixKeyService $pixKeyService,
    ) {}

    /** GET /api/pix-keys */
    public function index(Request $request): JsonResponse
    {
        $pixKeys = $this->pixKeyService->listForUser($request->user()->id);

        return response()->json([
            'data' => PixKeyResource::collection($pixKeys),
        ]);
    }

    /** POST /api/pix-keys */
    public function store(StorePixKeyRequest $request): JsonResponse
    {
        $dto = new StorePixKeyDTO(
            userId: $request->user()->id,
            type:   PixKeyType::from($request->input('type')),
            key:    $request->input('key'),
        );

        $pixKey = $this->pixKeyService->store($dto);

        PixKeyCreated::dispatch($pixKey, $request->user());

        return response()->json([
            'message' => 'Chave Pix adicionada com sucesso.',
            'data'    => new PixKeyResource($pixKey),
        ], 201);
    }

    /** PATCH /api/pix-keys/{id}/toggle */
    public function toggle(Request $request, int $id): JsonResponse
    {
        $pixKey = $this->pixKeyService->toggle($id, $request->user()->id);

        PixKeyToggled::dispatch($pixKey, $request->user(), $pixKey->status);

        return response()->json([
            'message' => $pixKey->status ? 'Chave Pix ativada.' : 'Chave Pix desativada.',
            'data'    => new PixKeyResource($pixKey),
        ]);
    }

    /** DELETE /api/pix-keys/{id} */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->pixKeyService->destroy($id, $request->user()->id);

        return response()->json([
            'message' => 'Chave Pix removida com sucesso.',
        ]);
    }
}
