<?php

declare(strict_types=1);

namespace App\Services\Integrations\Contracts;

use App\Services\Integrations\DTOs\StudentVerificationResult;

/**
 * Contract for all institutional source data connectors.
 */
interface InstitutionalDataProviderInterface
{
    /**
     * Get unique source system code (e.g. OFFICE_LIBRARY_SYS).
     */
    public function getSourceCode(): string;

    /**
     * Get readable display name for this system.
     */
    public function getSystemName(): string;

    /**
     * Associated office sequence number (1-15), or null for global sources.
     */
    public function getOfficeSequence(): ?int;

    /**
     * Query source system for student obligations and records.
     *
     * @param string $studentId Official Student ID (e.g. GCA/1042/18)
     * @param array $context Contextual data (department_id, clearance_type, etc.)
     * @return StudentVerificationResult
     */
    public function fetchStudentRecords(string $studentId, array $context = []): StudentVerificationResult;

    /**
     * Ping source system to verify availability and latency.
     *
     * @return array [bool 'healthy', int 'latency_ms', string 'message']
     */
    public function checkHealth(): array;
}
