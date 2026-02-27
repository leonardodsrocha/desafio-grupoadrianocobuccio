<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Domain\User\Repositories\UserRepositoryInterface;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class UserController extends Controller
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
    ) {}

    /** GET /api/user/account */
    public function account(Request $request): JsonResponse
    {
        return response()->json([
            'data' => new UserResource($request->user()),
        ]);
    }

    /**
     * GET /api/user/lookup?type=doc_ted&q=123456-3
     * GET /api/user/lookup?type=pix&q=...
     * Looks up a recipient; returns only public fields (no balance).
     */
    public function lookup(Request $request): JsonResponse
    {
        $type  = $request->query('type', '');
        $query = trim((string) $request->query('q', ''));

        if ($query === '') {
            return response()->json(['data' => null]);
        }

        $user = match ($type) {
            'doc_ted' => $this->userRepository->findByAccountNumber($query),
            'pix'     => $this->userRepository->findByPixKey($query),
            default   => null,
        };

        if ($user === null || $user->id === $request->user()->id) {
            return response()->json(['data' => null]);
        }

        return response()->json([
            'data' => [
                'id'             => $user->id,
                'name'           => $user->name,
                'email'          => $user->email,
                'document'       => $user->document,
                'account_number' => $user->account_number,
            ],
        ]);
    }
}
