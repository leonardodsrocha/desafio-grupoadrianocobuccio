<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\PixKey\Enums\PixKeyType;
use App\Domain\PixKey\Models\PixKey;
use App\Rules\ValidDocument;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PixKey
 */
class PixKeyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'type'       => $this->type instanceof PixKeyType ? $this->type->value : $this->type,
            'type_label' => $this->type instanceof PixKeyType ? $this->type->label() : $this->type,
            'key'        => $this->key,
            'key_masked' => $this->maskKey(),
            'status'     => (bool) $this->status,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }

    /**
     * Returns a display-friendly masked version of the key.
     *  - email    → as-is (already readable)
     *  - phone    → (XX) XXXXX-XXXX or (XX) XXXX-XXXX
     *  - document → 000.000.000-00 (CPF) or 00.000.000/0000-00 (CNPJ)
     */
    private function maskKey(): string
    {
        $type = $this->type instanceof PixKeyType ? $this->type : PixKeyType::from($this->type);

        return match($type) {
            PixKeyType::EMAIL    => $this->key,
            PixKeyType::PHONE    => $this->maskPhone($this->key),
            PixKeyType::DOCUMENT => ValidDocument::format($this->key),
        };
    }

    private function maskPhone(string $digits): string
    {
        $digits = preg_replace('/\D/', '', $digits);

        if (strlen($digits) === 11) {
            return sprintf('(%s) %s-%s',
                substr($digits, 0, 2),
                substr($digits, 2, 5),
                substr($digits, 7)
            );
        }

        if (strlen($digits) === 10) {
            return sprintf('(%s) %s-%s',
                substr($digits, 0, 2),
                substr($digits, 2, 4),
                substr($digits, 6)
            );
        }

        return $digits;
    }
}
