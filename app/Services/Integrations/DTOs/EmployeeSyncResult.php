<?php

declare(strict_types=1);

namespace App\Services\Integrations\DTOs;

class EmployeeSyncResult
{
    public function __construct(
        public readonly int $totalFetched,
        public readonly int $createdCount,
        public readonly int $updatedCount,
        public readonly int $transfersDetected,
        public readonly int $suspendedCount,
        public readonly array $logs = [],
        public readonly ?string $errorMessage = null,
        public readonly int $durationMs = 0
    ) {}

    public function toArray(): array
    {
        return [
            'total_fetched' => $this->totalFetched,
            'created_count' => $this->createdCount,
            'updated_count' => $this->updatedCount,
            'transfers_detected' => $this->transfersDetected,
            'suspended_count' => $this->suspendedCount,
            'logs' => $this->logs,
            'error_message' => $this->errorMessage,
            'duration_ms' => $this->durationMs,
        ];
    }
}
