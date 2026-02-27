<?php

declare(strict_types=1);

namespace App\Domain\Transaction\DTOs;

use App\Domain\Transaction\Enums\TransactionType;

final class TransferDTO
{
    public function __construct(
        public readonly int    $senderId,
        public readonly string $recipientIdentifier,
        public readonly string $transferType,        // 'doc_ted' | 'pix'
        public readonly float  $amount,
        public readonly string $description = 'Transferência',
    ) {}

    public function type(): TransactionType
    {
        return TransactionType::TRANSFER;
    }

    public static function fromArray(array $data, int $senderId): self
    {
        $type = $data['transfer_type'];

        $identifier = match ($type) {
            'doc_ted' => $data['recipient_account'],
            'pix'     => $data['recipient_pix_key'],
            default   => throw new \InvalidArgumentException("Invalid transfer_type: {$type}"),
        };

        return new self(
            senderId:             $senderId,
            recipientIdentifier: $identifier,
            transferType:        $type,
            amount:              (float) $data['amount'],
            description:         $data['description'] ?? ($type === 'pix' ? 'Transferência via PIX' : 'Transferência DOC/TED'),
        );
    }
}
