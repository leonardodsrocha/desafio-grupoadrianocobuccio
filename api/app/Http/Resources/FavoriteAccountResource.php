<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Domain\FavoriteAccount\Models\FavoriteAccount */
class FavoriteAccountResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var \App\Models\User|null $user */
        $user = $this->whenLoaded('favoriteUser');

        return [
            'id'      => $this->id,
            'account' => $user ? [
                'id'             => $user->id,
                'name'           => $user->name,
                'email'          => $user->email,
                'account_number' => $user->account_number,
            ] : null,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
