<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Transaction\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Transaction
 */
class TransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'ulid'        => $this->ulid,
            'type'        => $this->type->value,
            'type_label'  => $this->type->label(),
            'status'      => $this->status->value,
            'status_label' => $this->status->label(),
            'amount'      => number_format((float) $this->amount, 2, '.', ''),
            'description' => $this->description,
            'sender'      => $this->whenLoaded('sender', fn () => [
                'id'    => $this->sender->id,
                'name'  => $this->sender->name,
                'email' => $this->sender->email,
            ]),
            'recipient'   => $this->whenLoaded('recipient', fn () => [
                'id'    => $this->recipient->id,
                'name'  => $this->recipient->name,
                'email' => $this->recipient->email,
            ]),
            'is_reversible' => $this->isReversible(),
            'metadata'      => $this->metadata,
            'scheduled_at'  => $this->metadata['scheduled_at'] ?? null,
            'delay_seconds' => $this->metadata['delay_seconds'] ?? null,
            'created_at'    => $this->created_at?->toISOString(),
        ];
    }
}
