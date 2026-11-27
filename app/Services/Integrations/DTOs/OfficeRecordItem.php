<?php

declare(strict_types=1);

namespace App\Services\Integrations\DTOs;

class OfficeRecordItem
{
    public function __construct(
        public readonly string $recordType,
        public readonly string $itemIdentifier,
        public readonly string $itemTitle,
        public readonly string $status, // 'OUTSTANDING', 'CLEAR', 'OVERDUE', 'PENDING'
        public readonly float $obligationAmount = 0.0,
        public readonly ?string $issueDate = null,
        public readonly ?string $dueDate = null,
        public readonly ?string $returnDate = null,
        public readonly array $rawPayload = []
    ) {}

    public function toArray(): array
    {
        return [
            'record_type' => $this->recordType,
            'item_identifier' => $this->itemIdentifier,
            'item_title' => $this->itemTitle,
            'status' => $this->status,
            'obligation_amount' => $this->obligationAmount,
            'issue_date' => $this->issueDate,
            'due_date' => $this->dueDate,
            'return_date' => $this->returnDate,
            'raw_payload' => $this->rawPayload,
        ];
    }
}
