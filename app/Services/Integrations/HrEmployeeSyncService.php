<?php

declare(strict_types=1);

namespace App\Services\Integrations;

use App\Services\Database;
use App\Services\Integrations\DTOs\EmployeeSyncResult;
use Throwable;

class HrEmployeeSyncService
{
    private HrApiClient $apiClient;

    public function __construct(?HrApiClient $client = null)
    {
        $this->apiClient = $client ?? new HrApiClient();
    }

    /**
     * Run full automatic HR employee synchronization.
     */
    public function syncAllEmployees(?int $adminUserId = null): EmployeeSyncResult
    {
        $startTime = microtime(true);
        $totalFetched = 0;
        $createdCount = 0;
        $updatedCount = 0;
        $transfersDetected = 0;
        $suspendedCount = 0;
        $logs = [];

        try {
            $employees = $this->apiClient->fetchEmployees();
            $totalFetched = count($employees);

            $source = Database::fetchOne("SELECT id FROM institutional_sources WHERE code = 'HR_SYSTEM' LIMIT 1");
            $sourceId = $source ? (int)$source['id'] : 2;

            foreach ($employees as $emp) {
                $hrId = trim($emp['hr_employee_id']);
                $fullName = trim($emp['full_name']);
                $email = !empty($emp['email']) ? trim($emp['email']) : null;
                $phone = !empty($emp['phone']) ? trim($emp['phone']) : null;
                $dept = trim($emp['department']);
                $position = trim($emp['position']);
                $empType = $emp['employment_type'] ?? 'Permanent';
                $status = strtoupper(trim($emp['employment_status'] ?? 'ACTIVE'));
                $suggestedOfficeId = !empty($emp['suggested_office_id']) ? (int)$emp['suggested_office_id'] : null;

                $existing = Database::fetchOne(
                    "SELECT * FROM hr_employees WHERE hr_employee_id = :id LIMIT 1",
                    ['id' => $hrId]
                );

                if (!$existing) {
                    // Create new HR employee record
                    Database::execute(
                        "INSERT INTO hr_employees (
                            hr_employee_id, full_name, email, phone, department, position,
                            employment_type, employment_status, suggested_office_id, sync_status,
                            department_transfer_flag, raw_hr_data, last_synced_at, created_at, updated_at
                        ) VALUES (
                            :id, :name, :email, :phone, :dept, :pos,
                            :etype, :status, :office_id, 'SYNCED',
                            0, :raw, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
                        )",
                        [
                            'id' => $hrId,
                            'name' => $fullName,
                            'email' => $email,
                            'phone' => $phone,
                            'dept' => $dept,
                            'pos' => $position,
                            'etype' => $empType,
                            'status' => $status,
                            'office_id' => $suggestedOfficeId,
                            'raw' => json_encode($emp),
                        ]
                    );
                    $createdCount++;
                    $logs[] = "Imported new employee: {$fullName} ({$hrId}) in {$dept}.";

                    // Record sync history
                    Database::execute(
                        "INSERT INTO employee_sync_history (
                            hr_employee_id, change_type, description, new_data_json, performed_by_user_id, synced_at
                        ) VALUES (
                            :id, 'IMPORTED', :desc, :new, :by_uid, CURRENT_TIMESTAMP
                        )",
                        [
                            'id' => $hrId,
                            'desc' => "Initial sync import from HRMS: {$fullName} ({$position})",
                            'new' => json_encode($emp),
                            'by_uid' => $adminUserId,
                        ]
                    );
                } else {
                    // Check for department transfer
                    $deptChanged = ($existing['department'] !== $dept);
                    $prevDept = $existing['previous_department'];
                    $transferFlag = (int)$existing['department_transfer_flag'];

                    if ($deptChanged) {
                        $transferFlag = 1;
                        $prevDept = $existing['department'];
                        $transfersDetected++;
                        $logs[] = "Department Transfer Detected: {$fullName} ({$hrId}) moved from '{$prevDept}' to '{$dept}'.";

                        // Log department transfer event in audit history
                        Database::execute(
                            "INSERT INTO employee_sync_history (
                                hr_employee_id, change_type, description, old_data_json, new_data_json, performed_by_user_id, synced_at
                            ) VALUES (
                                :id, 'DEPARTMENT_TRANSFER', :desc, :old, :new, :by_uid, CURRENT_TIMESTAMP
                            )",
                            [
                                'id' => $hrId,
                                'desc' => "Transferred from {$prevDept} to {$dept}",
                                'old' => json_encode(['department' => $prevDept, 'position' => $existing['position']]),
                                'new' => json_encode(['department' => $dept, 'position' => $position]),
                                'by_uid' => $adminUserId,
                            ]
                        );
                    }

                    // Check for inactivity/suspension
                    if ($status === 'INACTIVE' || $status === 'TERMINATED' || $status === 'SUSPENDED') {
                        // Suspend user login access in users table while strictly preserving all historical approval records
                        $userUpdate = Database::execute(
                            "UPDATE users SET is_active = 0 WHERE hr_employee_id = :id",
                            ['id' => $hrId]
                        );

                        if ($userUpdate > 0) {
                            $suspendedCount++;
                            $logs[] = "Deactivated user account for inactive employee: {$fullName} ({$hrId}). Historical approval records preserved.";
                        }
                    }

                    // Update HR employee record
                    Database::execute(
                        "UPDATE hr_employees SET
                            full_name = :name,
                            email = :email,
                            phone = :phone,
                            department = :dept,
                            position = :pos,
                            employment_type = :etype,
                            employment_status = :status,
                            suggested_office_id = :office_id,
                            department_transfer_flag = :xfer_flag,
                            previous_department = :prev_dept,
                            sync_status = 'SYNCED',
                            raw_hr_data = :raw,
                            last_synced_at = CURRENT_TIMESTAMP,
                            updated_at = CURRENT_TIMESTAMP
                         WHERE hr_employee_id = :id",
                        [
                            'name' => $fullName,
                            'email' => $email,
                            'phone' => $phone,
                            'dept' => $dept,
                            'pos' => $position,
                            'etype' => $empType,
                            'status' => $status,
                            'office_id' => $suggestedOfficeId,
                            'xfer_flag' => $transferFlag,
                            'prev_dept' => $prevDept,
                            'raw' => json_encode($emp),
                            'id' => $hrId,
                        ]
                    );
                    $updatedCount++;
                }

                // Associate user account if exists by hr_employee_id or matching email
                if (!empty($email)) {
                    Database::execute(
                        "UPDATE hr_employees SET user_id = (
                            SELECT id FROM users WHERE hr_employee_id = :hr_id OR email = :email LIMIT 1
                        ) WHERE hr_employee_id = :hr_id2",
                        ['hr_id' => $hrId, 'email' => $email, 'hr_id2' => $hrId]
                    );

                    // Ensure user's hr_employee_id is linked
                    Database::execute(
                        "UPDATE users SET hr_employee_id = :hr_id WHERE email = :email AND (hr_employee_id IS NULL OR hr_employee_id = '')",
                        ['hr_id' => $hrId, 'email' => $email]
                    );
                }
            }

            $durationMs = (int)round((microtime(true) - $startTime) * 1000);

            // Log overall sync
            Database::execute(
                "INSERT INTO integration_sync_logs (
                    source_id, sync_type, reference_id, triggered_by_user_id, status,
                    records_processed, records_created, records_updated, duration_ms, created_at
                ) VALUES (
                    :src_id, 'HR_EMPLOYEE_SYNC', 'FULL_SYNC', :by_uid, 'SUCCESS',
                    :tot, :created, :updated, :dur, CURRENT_TIMESTAMP
                )",
                [
                    'src_id' => $sourceId,
                    'by_uid' => $adminUserId,
                    'tot' => $totalFetched,
                    'created' => $createdCount,
                    'updated' => $updatedCount,
                    'dur' => $durationMs,
                ]
            );

            // Update source status
            Database::execute(
                "UPDATE institutional_sources 
                 SET last_sync_at = CURRENT_TIMESTAMP, status = 'HEALTHY' 
                 WHERE id = :id",
                ['id' => $sourceId]
            );

            return new EmployeeSyncResult(
                totalFetched: $totalFetched,
                createdCount: $createdCount,
                updatedCount: $updatedCount,
                transfersDetected: $transfersDetected,
                suspendedCount: $suspendedCount,
                logs: $logs,
                durationMs: $durationMs
            );
        } catch (Throwable $e) {
            $durationMs = (int)round((microtime(true) - $startTime) * 1000);
            return new EmployeeSyncResult(
                totalFetched: 0,
                createdCount: 0,
                updatedCount: 0,
                transfersDetected: 0,
                suspendedCount: 0,
                logs: [],
                errorMessage: $e->getMessage(),
                durationMs: $durationMs
            );
        }
    }

    /**
     * Register an employee manually with HR duplicate check and pre-validation.
     */
    public static function registerManualEmployee(array $data, ?int $adminUserId = null): array
    {
        $hrId = trim($data['hr_employee_id'] ?? '');
        $fullName = trim($data['full_name'] ?? '');
        $email = trim($data['email'] ?? '');
        $dept = trim($data['department'] ?? '');
        $position = trim($data['position'] ?? '');
        $suggestedOfficeId = !empty($data['suggested_office_id']) ? (int)$data['suggested_office_id'] : null;

        if (empty($hrId) || empty($fullName) || empty($dept) || empty($position)) {
            throw new \InvalidArgumentException("All required fields (HR Employee ID, Full Name, Department, Position) must be provided.");
        }

        // Duplicate check in hr_employees
        $existing = Database::fetchOne(
            "SELECT id, full_name FROM hr_employees WHERE hr_employee_id = :id LIMIT 1",
            ['id' => $hrId]
        );
        if ($existing) {
            throw new \InvalidArgumentException("An employee with HR Employee ID '{$hrId}' is already registered ({$existing['full_name']}).");
        }

        if (!empty($email)) {
            $existingEmail = Database::fetchOne(
                "SELECT id, full_name FROM hr_employees WHERE email = :email LIMIT 1",
                ['email' => $email]
            );
            if ($existingEmail) {
                throw new \InvalidArgumentException("An employee with email '{$email}' already exists in the HR register.");
            }
        }

        Database::execute(
            "INSERT INTO hr_employees (
                hr_employee_id, full_name, email, phone, department, position,
                employment_type, employment_status, suggested_office_id, sync_status,
                department_transfer_flag, created_at, updated_at
            ) VALUES (
                :id, :name, :email, :phone, :dept, :pos,
                :etype, 'ACTIVE', :office_id, 'MANUAL_ENTRY',
                0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
            )",
            [
                'id' => $hrId,
                'name' => $fullName,
                'email' => $email ?: null,
                'phone' => trim($data['phone'] ?? '') ?: null,
                'dept' => $dept,
                'pos' => $position,
                'etype' => $data['employment_type'] ?? 'Permanent',
                'office_id' => $suggestedOfficeId,
            ]
        );

        $employeeId = (int)Database::lastInsertId();

        // Record history
        Database::execute(
            "INSERT INTO employee_sync_history (
                hr_employee_id, change_type, description, new_data_json, performed_by_user_id, synced_at
            ) VALUES (
                :id, 'MANUAL_REGISTRATION', :desc, :new, :by_uid, CURRENT_TIMESTAMP
            )",
            [
                'id' => $hrId,
                'desc' => "Manually registered by Clearance Administrator: {$fullName} ({$position})",
                'new' => json_encode($data),
                'by_uid' => $adminUserId,
            ]
        );

        return ['id' => $employeeId, 'hr_employee_id' => $hrId];
    }
}
