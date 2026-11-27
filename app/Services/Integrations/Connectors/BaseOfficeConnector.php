<?php

declare(strict_types=1);

namespace App\Services\Integrations\Connectors;

use App\Services\Database;
use App\Services\Integrations\Contracts\InstitutionalDataProviderInterface;
use App\Services\Integrations\DTOs\OfficeRecordItem;
use App\Services\Integrations\DTOs\StudentVerificationResult;
use Throwable;

abstract class BaseOfficeConnector implements InstitutionalDataProviderInterface
{
    protected string $sourceCode;
    protected string $systemName;
    protected ?int $officeSequence = null;

    public function getSourceCode(): string
    {
        return $this->sourceCode;
    }

    public function getSystemName(): string
    {
        return $this->systemName;
    }

    public function getOfficeSequence(): ?int
    {
        return $this->officeSequence;
    }

    /**
     * Get the database source record ID for logging.
     */
    protected function getSourceId(): int
    {
        $src = Database::fetchOne(
            "SELECT id FROM institutional_sources WHERE code = :code LIMIT 1",
            ['code' => $this->sourceCode]
        );
        return $src ? (int)$src['id'] : 1;
    }

    /**
     * Log a synchronization attempt.
     */
    protected function logSync(
        string $studentId,
        string $status,
        int $recordsCount,
        int $durationMs,
        ?string $error = null
    ): void {
        try {
            $sourceId = $this->getSourceId();
            Database::execute(
                "INSERT INTO integration_sync_logs (
                    source_id, sync_type, reference_id, status, records_processed, duration_ms, error_message, created_at
                ) VALUES (
                    :src_id, 'STUDENT_VERIFICATION', :ref, :st, :cnt, :dur, :err, CURRENT_TIMESTAMP
                )",
                [
                    'src_id' => $sourceId,
                    'ref' => $studentId,
                    'st' => $status,
                    'cnt' => $recordsCount,
                    'dur' => $durationMs,
                    'err' => $error,
                ]
            );

            // Update source last_sync_at
            $hasErr = ($error !== null ? 1 : 0);
            $newStatus = ($status === 'SUCCESS' ? 'HEALTHY' : 'DEGRADED');
            Database::execute(
                "UPDATE institutional_sources 
                 SET last_sync_at = CURRENT_TIMESTAMP, 
                     status = ?,
                     last_error_at = CASE WHEN ? = 1 THEN CURRENT_TIMESTAMP ELSE last_error_at END,
                     last_error_message = CASE WHEN ? = 1 THEN ? ELSE last_error_message END
                 WHERE id = ?",
                [
                    $newStatus,
                    $hasErr,
                    $hasErr,
                    $error,
                    $sourceId,
                ]
            );
        } catch (Throwable $e) {
            // Do not break execution on logging failure
            error_log("Failed to log sync: " . $e->getMessage());
        }
    }

    /**
     * Default health check (queries institutional source).
     */
    public function checkHealth(): array
    {
        $startTime = microtime(true);
        try {
            $source = Database::fetchOne(
                "SELECT is_active, status FROM institutional_sources WHERE code = :code LIMIT 1",
                ['code' => $this->sourceCode]
            );

            $latency = (int)round((microtime(true) - $startTime) * 1000);

            if (!$source || !(int)$source['is_active']) {
                return [
                    'healthy' => false,
                    'latency_ms' => $latency,
                    'message' => 'Source is inactive or not configured in system settings.',
                ];
            }

            return [
                'healthy' => true,
                'latency_ms' => max(1, $latency),
                'message' => "Successfully connected to {$this->systemName}.",
            ];
        } catch (Throwable $e) {
            return [
                'healthy' => false,
                'latency_ms' => 0,
                'message' => 'Connection error: ' . $e->getMessage(),
            ];
        }
    }
}
