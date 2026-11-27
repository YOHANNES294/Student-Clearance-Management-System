<?php

declare(strict_types=1);

namespace App\Services\Integrations\Connectors;

use App\Services\Database;
use App\Services\Integrations\DTOs\OfficeRecordItem;
use App\Services\Integrations\DTOs\StudentVerificationResult;
use RuntimeException;

/**
 * OFFICE 10 — DEPARTMENT HEAD CONNECTOR
 * Department academic records, departmental lab clearance, thesis submission.
 * Enforces strict department isolation!
 */
class DepartmentHeadConnector extends BaseOfficeConnector
{
    protected string $sourceCode = 'OFFICE_DEPT_SYS';
    protected string $systemName = 'Department Academic & Laboratory Clearance Portal';
    protected ?int $officeSequence = 10;

    public function fetchStudentRecords(string $studentId, array $context = []): StudentVerificationResult
    {
        $startTime = microtime(true);
        $normId = strtoupper(trim($studentId));
        $records = [];
        $hasOutstanding = false;
        $obligationsCount = 0;

        // Retrieve student's assigned department
        $student = Database::fetchOne(
            "SELECT s.id, s.department_id, d.name as department_name, d.code as department_code 
             FROM students s
             LEFT JOIN departments d ON s.department_id = d.id
             WHERE s.student_id_number = :id OR s.student_id_code = :id2
             LIMIT 1",
            ['id' => $normId, 'id2' => $normId]
        );

        $deptName = $student['department_name'] ?? 'Assigned Academic Department';
        $deptCode = $student['department_code'] ?? 'DEPT';
        $studentDeptId = isset($student['department_id']) ? (int)$student['department_id'] : null;

        // Check if caller provides context of an officer attempting cross-department access
        if (!empty($context['officer_department_id']) && $studentDeptId !== null) {
            if ((int)$context['officer_department_id'] !== $studentDeptId) {
                throw new RuntimeException("Strict Department Isolation Violation: Officer from department #{$context['officer_department_id']} cannot view department records for {$deptName} (Department #{$studentDeptId}).");
            }
        }

        if (str_contains($normId, 'THESIS-PENDING')) {
            $hasOutstanding = true;
            $obligationsCount = 1;
            $records[] = new OfficeRecordItem(
                recordType: 'THESIS_SUBMISSION',
                itemIdentifier: 'THS-' . $deptCode . '-09',
                itemTitle: 'Senior Research Project / Capstone Thesis Hardbound Copy',
                status: 'OUTSTANDING',
                obligationAmount: 0.0,
                issueDate: '2026-01-05',
                dueDate: '2026-02-15',
                returnDate: null,
                rawPayload: ['advisor' => 'Department Academic Committee', 'status' => 'Pending Final Defense Grade']
            );
        } else {
            $records[] = new OfficeRecordItem(
                recordType: 'DEPARTMENT_LAB_CLEARANCE',
                itemIdentifier: 'LAB-' . $deptCode . '-CLR',
                itemTitle: "{$deptName} Specialized Laboratory & Resource Clearance",
                status: 'CLEAR',
                obligationAmount: 0.0,
                issueDate: '2026-01-10',
                dueDate: null,
                returnDate: '2026-01-20',
                rawPayload: ['department' => $deptName, 'coordinator' => 'Lab Supervisor']
            );

            $records[] = new OfficeRecordItem(
                recordType: 'THESIS_SUBMISSION',
                itemIdentifier: 'THS-' . $deptCode . '-OK',
                itemTitle: 'Final Senior Project Document & CD Archive Submitted to Department',
                status: 'CLEAR',
                obligationAmount: 0.0,
                issueDate: '2026-01-15',
                dueDate: null,
                returnDate: '2026-01-22',
                rawPayload: ['advisor' => 'Department Committee', 'grade' => 'A']
            );
        }

        $durationMs = (int)round((microtime(true) - $startTime) * 1000);
        $this->logSync($normId, 'SUCCESS', count($records), $durationMs);

        $status = $hasOutstanding ? StudentVerificationResult::STATUS_OUTSTANDING : StudentVerificationResult::STATUS_CLEAR;
        $headline = $hasOutstanding
            ? "{$deptName} HEAD: OUTSTANDING ({$obligationsCount} pending departmental requirement(s))"
            : "{$deptName} REQUIREMENTS & SENIOR CAPSTONE FULLY APPROVED.";

        return new StudentVerificationResult(
            sourceCode: $this->sourceCode,
            sourceSystemName: $this->systemName,
            studentId: $normId,
            verificationStatus: $status,
            obligationsCount: $obligationsCount,
            summaryHeadline: $headline,
            recordItems: $records,
            sourceReferenceCode: 'DEPT-' . $deptCode . '-' . substr(md5($normId), 0, 6),
            metadata: ['department_id' => $studentDeptId, 'department_name' => $deptName]
        );
    }
}
