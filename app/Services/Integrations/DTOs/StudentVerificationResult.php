<?php

declare(strict_types=1);

namespace App\Services\Integrations\DTOs;

class StudentVerificationResult
{
    public const STATUS_CLEAR = 'CLEAR';
    public const STATUS_OUTSTANDING = 'OUTSTANDING';
    public const STATUS_UNAVAILABLE = 'UNAVAILABLE';
    public const STATUS_NOT_CONFIGURED = 'NOT_CONFIGURED';
    public const STATUS_PENDING_VERIFICATION = 'PENDING_VERIFICATION';
    public const STATUS_INCOMPLETE = 'INCOMPLETE';

    /**
     * @param string $sourceCode
     * @param string $sourceSystemName
     * @param string $studentId
     * @param string $verificationStatus (One of self::STATUS_*)
     * @param int $obligationsCount
     * @param string $summaryHeadline
     * @param OfficeRecordItem[] $recordItems
     * @param string|null $sourceReferenceCode
     * @param array $metadata
     * @param string|null $errorMessage
     */
    public function __construct(
        public readonly string $sourceCode,
        public readonly string $sourceSystemName,
        public readonly string $studentId,
        public readonly string $verificationStatus,
        public readonly int $obligationsCount,
        public readonly string $summaryHeadline,
        public readonly array $recordItems = [],
        public readonly ?string $sourceReferenceCode = null,
        public readonly array $metadata = [],
        public readonly ?string $errorMessage = null,
        public readonly ?string $syncTimestamp = null
    ) {}

    public function isClear(): bool
    {
        return $this->verificationStatus === self::STATUS_CLEAR && $this->obligationsCount === 0;
    }

    public function isUnavailable(): bool
    {
        return $this->verificationStatus === self::STATUS_UNAVAILABLE;
    }

    public function hasObligations(): bool
    {
        return $this->obligationsCount > 0 || $this->verificationStatus === self::STATUS_OUTSTANDING;
    }

    public function toArray(): array
    {
        return [
            'source_code' => $this->sourceCode,
            'source_system_name' => $this->sourceSystemName,
            'student_id' => $this->studentId,
            'verification_status' => $this->verificationStatus,
            'obligations_count' => $this->obligationsCount,
            'summary_headline' => $this->summaryHeadline,
            'source_reference_code' => $this->sourceReferenceCode,
            'metadata' => $this->metadata,
            'error_message' => $this->errorMessage,
            'sync_timestamp' => $this->syncTimestamp ?? date('Y-m-d H:i:s'),
            'record_items' => array_map(fn($item) => $item instanceof OfficeRecordItem ? $item->toArray() : $item, $this->recordItems),
        ];
    }
}
