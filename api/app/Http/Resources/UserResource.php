<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'name'           => $this->name,
            'email'          => $this->email,
            'document'       => $this->document,
            'document_type'  => $this->document
                ? (strlen($this->document) === 11 ? 'cpf' : 'cnpj')
                : null,
            'balance'        => number_format((float) $this->balance, 2, '.', ''),
            'account_number' => $this->account_number,
            'email_verified' => $this->hasVerifiedEmail(),
            'created_at'     => $this->created_at?->toISOString(),
        ];
    }
}
