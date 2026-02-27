<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Transaction\DepositRequest;
use App\Http\Requests\Transaction\TransferRequest;
use App\Http\Resources\TransactionResource;
use App\Domain\Transaction\DTOs\DepositDTO;
use App\Domain\Transaction\DTOs\TransferDTO;
use App\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function __construct(
        private readonly WalletService $walletService,
    ) {}

    /**
     * GET /api/transactions
     * List authenticated user's transactions (paginated).
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->query('per_page', 15), 100);

        $paginator = $this->walletService->historyForUser(
            $request->user()->id,
            $perPage
        );

        return response()->json([
            'data'  => TransactionResource::collection($paginator->items()),
            'meta'  => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
            ],
        ]);
    }

    /**
     * GET /api/transactions/{ulid}
     * Show a single transaction.
     */
    public function show(Request $request, string $ulid): JsonResponse
    {
        $transaction = $this->walletService->getTransactionForUser($ulid, $request->user()->id);

        if (!$transaction) {
            return response()->json(['message' => 'Transação não encontrada.'], 404);
        }

        return response()->json(['data' => new TransactionResource($transaction)]);
    }

    /**
     * POST /api/transactions/deposit
     */
    public function deposit(DepositRequest $request): JsonResponse
    {
        $dto = DepositDTO::fromArray($request->validated(), $request->user()->id);

        $transaction = $this->walletService->deposit($dto);

        return response()->json([
            'message' => 'Depósito realizado com sucesso.',
            'data'    => new TransactionResource($transaction),
        ], 201);
    }

    /**
     * POST /api/transactions/transfer
     */
    public function transfer(TransferRequest $request): JsonResponse
    {
        $dto = TransferDTO::fromArray($request->validated(), $request->user()->id);

        $transaction = $this->walletService->transfer($dto);

        return response()->json([
            'message' => 'Transferência realizada com sucesso.',
            'data'    => new TransactionResource($transaction),
        ], 201);
    }

    /**
     * POST /api/transactions/{ulid}/reverse
     */
    public function reverse(Request $request, string $ulid): JsonResponse
    {
        $transaction = $this->walletService->getTransactionForUser($ulid, $request->user()->id);

        if (!$transaction) {
            return response()->json(['message' => 'Transação não encontrada.'], 404);
        }

        $reversal = $this->walletService->reverse($transaction, $request->user()->id);

        return response()->json([
            'message' => 'Estorno realizado com sucesso.',
            'data'    => new TransactionResource($reversal),
        ]);
    }
}
