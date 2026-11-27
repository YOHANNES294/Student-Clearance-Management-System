<?php

declare(strict_types=1);

namespace App\Services\Integrations;

use App\Services\Database;
use App\Services\Integrations\Connectors\AcademicPresidentConnector;
use App\Services\Integrations\Connectors\AdminFinanceConnector;
use App\Services\Integrations\Connectors\CashOfficeConnector;
use App\Services\Integrations\Connectors\CollegePresidentConnector;
use App\Services\Integrations\Connectors\DepartmentHeadConnector;
use App\Services\Integrations\Connectors\FinanceAccountantConnector;
use App\Services\Integrations\Connectors\FinanceHeadConnector;
use App\Services\Integrations\Connectors\GeneralStoreConnector;
use App\Services\Integrations\Connectors\GradeEncoderConnector;
use App\Services\Integrations\Connectors\HumanResourceConnector;
use App\Services\Integrations\Connectors\LegalServiceConnector;
use App\Services\Integrations\Connectors\LibraryConnector;
use App\Services\Integrations\Connectors\RecordOfficeConnector;
use App\Services\Integrations\Connectors\RegistrarHeadConnector;
use App\Services\Integrations\Connectors\StudentSupportConnector;
use App\Services\Integrations\Contracts\InstitutionalDataProviderInterface;
use App\Services\Integrations\DTOs\OfficeRecordItem;
use App\Services\Integrations\DTOs\StudentVerificationResult;
use App\Services\Identity\StudentIdentityResolver;
use RuntimeException;
use Throwable;

class OfficeDataIntegrationService
{
    /**
     * Map of office sequence numbers to connector class names.
     */
    private static array $connectorMap = [
        1 => RecordOfficeConnector::class,
        2 => CashOfficeConnector::class,
        3 => GradeEncoderConnector::class,
        4 => FinanceAccountantConnector::class,
        5 => FinanceHeadConnector::class,
        6 => AdminFinanceConnector::class,
        7 => LibraryConnector::class,
        8 => GeneralStoreConnector::class,
        9 => HumanResourceConnector::class,
        10 => DepartmentHeadConnector::class,
        11 => AcademicPresidentConnector::class,
        12 => LegalServiceConnector::class,
        13 => StudentSupportConnector::class,
        14 => CollegePresidentConnector::class,
        15 => RegistrarHeadConnector::class,
    ];

    /**
     * Get the connector instance for a given office sequence or ID.
     */
    public static function getConnectorForOffice(int $officeId): ?InstitutionalDataProviderInterface
    {
        $office = Database::fetchOne("SELECT id, sequence_number, code FROM offices WHERE id = :id LIMIT 1", ['id' => $officeId]);
        if (!$office) {
            return null;
        }

        $seq = (int)$office['sequence_number'];
        $class = self::$connectorMap[$seq] ?? null;
        if ($class && class_exists($class)) {
            return new $class();
        }

        return null;
    }

    /**
     * Initialize verification snapshots for a newly submitted clearance request.
     */
    public static function initializeClearanceSnapshots(int $requestId, int $studentId): void
    {
        $student = Database::fetchOne(
            "SELECT s.id, s.student_id_number, s.student_id_code, s.department_id, u.full_name
             FROM students s
             JOIN users u ON s.user_id = u.id
             WHERE s.id = :id LIMIT 1",
            ['id' => $studentId]
        );

        if (!$student) {
            return;
        }

        $studentIdNumber = $student['student_id_number'] ?: $student['student_id_code'];

        // Automatically fetch data for key initial and high-impact offices:
        // 1 (Record), 2 (Cash), 4 (Finance), 7 (Library), 8 (General Store), 10 (Department), 13 (Student Support)
        $initialOffices = [1, 2, 4, 7, 8, 10, 13];
        foreach ($initialOffices as $seq) {
            $office = Database::fetchOne("SELECT id FROM offices WHERE sequence_number = :seq LIMIT 1", ['seq' => $seq]);
            if ($office) {
                try {
                    self::fetchAndStoreOfficeVerification(
                        $requestId,
                        (int)$office['id'],
                        $studentIdNumber,
                        [
                            'clearance_request_id' => $requestId,
                            'student_department_id' => $student['department_id'],
                        ]
                    );
                } catch (Throwable $e) {
                    error_log("Failed initial snapshot for office #{$seq}: " . $e->getMessage());
                }
            }
        }
    }

    /**
     * Refresh verification records for a specific office and clearance request.
     */
    public static function refreshVerification(int $requestId, int $officeId, array $user): array
    {
        // 1. Fetch clearance request and student
        $req = Database::fetchOne(
            "SELECT cr.id, cr.student_id, s.student_id_number, s.student_id_code, s.department_id 
             FROM clearance_requests cr
             JOIN students s ON cr.student_id = s.id
             WHERE cr.id = :id LIMIT 1",
            ['id' => $requestId]
        );

        if (!$req) {
            throw new RuntimeException("Clearance request not found.");
        }

        $studentDeptId = isset($req['department_id']) ? (int)$req['department_id'] : null;

        // 2. Enforce strict office access policy
        OfficeAccessPolicy::authorizeOfficeAccess($user, $officeId, $studentDeptId);

        $studentIdNumber = $req['student_id_number'] ?: $req['student_id_code'];

        // 3. Fetch from source connector and store snapshot
        return self::fetchAndStoreOfficeVerification(
            $requestId,
            $officeId,
            $studentIdNumber,
            [
                'clearance_request_id' => $requestId,
                'student_department_id' => $studentDeptId,
                'officer_department_id' => $user['department_id'] ?? null,
                'user_role' => $user['role'] ?? '',
                'user_office_sequence' => $user['office_sequence'] ?? null,
            ]
        );
    }

    /**
     * Get or create verification snapshot for an office review screen.
     */
    public static function getVerificationForReview(int $requestId, int $officeId, array $user): array
    {
        $req = Database::fetchOne(
            "SELECT cr.id, cr.student_id, s.student_id_number, s.student_id_code, s.department_id 
             FROM clearance_requests cr
             JOIN students s ON cr.student_id = s.id
             WHERE cr.id = :id LIMIT 1",
            ['id' => $requestId]
        );

        if (!$req) {
            throw new RuntimeException("Clearance request not found.");
        }

        $studentDeptId = isset($req['department_id']) ? (int)$req['department_id'] : null;

        // Enforce backend data isolation
        OfficeAccessPolicy::authorizeOfficeAccess($user, $officeId, $studentDeptId);

        // Check if snapshot exists
        $snapshot = Database::fetchOne(
            "SELECT * FROM office_verification_snapshots 
             WHERE clearance_request_id = :crid AND office_id = :oid LIMIT 1",
            ['crid' => $requestId, 'oid' => $officeId]
        );

        if ($snapshot) {
            // Load record references
            $items = Database::query(
                "SELECT * FROM office_source_record_references WHERE snapshot_id = :sid ORDER BY id ASC",
                ['sid' => $snapshot['id']]
            );

            return [
                'snapshot' => $snapshot,
                'record_items' => $items,
            ];
        }

        // Otherwise, fetch now
        $studentIdNumber = $req['student_id_number'] ?: $req['student_id_code'];
        return self::fetchAndStoreOfficeVerification(
            $requestId,
            $officeId,
            $studentIdNumber,
            [
                'clearance_request_id' => $requestId,
                'student_department_id' => $studentDeptId,
                'officer_department_id' => $user['department_id'] ?? null,
                'user_role' => $user['role'] ?? '',
                'user_office_sequence' => $user['office_sequence'] ?? null,
            ]
        );
    }

    /**
     * Fetch records via connector, record snapshot & line items, and return structured result.
     */
    private static function fetchAndStoreOfficeVerification(
        int $requestId,
        int $officeId,
        string $studentIdNumber,
        array $context = []
    ): array {
        $connector = self::getConnectorForOffice($officeId);
        if (!$connector) {
            throw new RuntimeException("No data connector registered for Office ID #{$officeId}.");
        }

        $sourceCode = $connector->getSourceCode();
        $source = Database::fetchOne("SELECT id FROM institutional_sources WHERE code = :code LIMIT 1", ['code' => $sourceCode]);
        $sourceId = $source ? (int)$source['id'] : 1;

        // Execute retrieval with error boundary
        try {
            $result = $connector->fetchStudentRecords($studentIdNumber, $context);
        } catch (Throwable $e) {
            // Fail-safe requirement: System unavailability must NEVER produce a silent clear
            $result = new StudentVerificationResult(
                sourceCode: $sourceCode,
                sourceSystemName: $connector->getSystemName(),
                studentId: $studentIdNumber,
                verificationStatus: StudentVerificationResult::STATUS_UNAVAILABLE,
                obligationsCount: 1,
                summaryHeadline: "SOURCE SYSTEM UNAVAILABLE: Unable to query institutional records at this time.",
                recordItems: [],
                errorMessage: $e->getMessage()
            );

            // Log error into integration_error_logs
            try {
                Database::execute(
                    "INSERT INTO integration_error_logs (source_id, error_type, message, context_json, created_at)
                     VALUES (:src_id, 'SYSTEM_UNAVAILABLE', :msg, :ctx, CURRENT_TIMESTAMP)",
                    [
                        'src_id' => $sourceId,
                        'msg' => $e->getMessage(),
                        'ctx' => json_encode(['student_id' => $studentIdNumber, 'office_id' => $officeId]),
                    ]
                );
            } catch (Throwable) {}
        }

        // Upsert into office_verification_snapshots
        $existing = Database::fetchOne(
            "SELECT id FROM office_verification_snapshots WHERE clearance_request_id = :crid AND office_id = :oid LIMIT 1",
            ['crid' => $requestId, 'oid' => $officeId]
        );

        $now = date('Y-m-d H:i:s');
        if ($existing) {
            $snapshotId = (int)$existing['id'];
            Database::execute(
                "UPDATE office_verification_snapshots SET
                    source_id = ?,
                    student_id_number = ?,
                    verification_status = ?,
                    obligations_count = ?,
                    summary_headline = ?,
                    details_json = ?,
                    source_system_name = ?,
                    source_reference_code = ?,
                    last_sync_timestamp = ?,
                    verified_at = ?
                 WHERE id = ?",
                [
                    $sourceId,
                    $studentIdNumber,
                    $result->verificationStatus,
                    $result->obligationsCount,
                    $result->summaryHeadline,
                    json_encode($result->metadata),
                    $result->sourceSystemName,
                    $result->sourceReferenceCode,
                    $now,
                    $now,
                    $snapshotId,
                ]
            );

            // Delete old line items
            Database::execute("DELETE FROM office_source_record_references WHERE snapshot_id = :sid", ['sid' => $snapshotId]);
        } else {
            Database::execute(
                "INSERT INTO office_verification_snapshots (
                    clearance_request_id, office_id, source_id, student_id_number,
                    verification_status, obligations_count, summary_headline, details_json,
                    source_system_name, source_reference_code, last_sync_timestamp, verified_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $requestId,
                    $officeId,
                    $sourceId,
                    $studentIdNumber,
                    $result->verificationStatus,
                    $result->obligationsCount,
                    $result->summaryHeadline,
                    json_encode($result->metadata),
                    $result->sourceSystemName,
                    $result->sourceReferenceCode,
                    $now,
                    $now,
                ]
            );
            $snapshotId = (int)Database::lastInsertId();
        }

        // Insert record line items
        $insertedItems = [];
        foreach ($result->recordItems as $item) {
            $itemArray = $item instanceof OfficeRecordItem ? $item->toArray() : $item;
            Database::execute(
                "INSERT INTO office_source_record_references (
                    snapshot_id, record_type, item_identifier, item_title, status,
                    obligation_amount, issue_date, due_date, return_date, raw_payload_json, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $snapshotId,
                    $itemArray['record_type'] ?? 'RECORD',
                    $itemArray['item_identifier'] ?? 'REF-01',
                    $itemArray['item_title'] ?? 'Record',
                    $itemArray['status'] ?? 'CLEAR',
                    $itemArray['obligation_amount'] ?? 0.0,
                    $itemArray['issue_date'] ?? null,
                    $itemArray['due_date'] ?? null,
                    $itemArray['return_date'] ?? null,
                    json_encode($itemArray['raw_payload'] ?? []),
                    $now,
                ]
            );
            $itemArray['id'] = (int)Database::lastInsertId();
            $insertedItems[] = $itemArray;
        }

        $snapshot = Database::fetchOne("SELECT * FROM office_verification_snapshots WHERE id = :id LIMIT 1", ['id' => $snapshotId]);

        return [
            'snapshot' => $snapshot,
            'record_items' => $insertedItems,
        ];
    }
}
