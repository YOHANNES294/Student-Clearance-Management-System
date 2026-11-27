<?php

declare(strict_types=1);

namespace App\Services\Integrations\Connectors;

use App\Services\Integrations\DTOs\OfficeRecordItem;
use App\Services\Integrations\DTOs\StudentVerificationResult;

/**
 * OFFICE 9 — HUMAN RESOURCE CONNECTOR
 * Student work-study records, employment-related student obligations, institutional property.
 */
class HumanResourceConnector extends BaseOfficeConnector
{
    protected string $sourceCode = 'OFFICE_HR_STUDENT_SYS';
    protected string $systemName = 'HR Work-Study & Student Employment Register';
    protected ?int $officeSequence = 9;

    public function fetchStudentRecords(string $studentId, array $context = []): StudentVerificationResult
    {
        $startTime = microtime(true);
        $normId = strtoupper(trim($studentId));
        $records = [];
        $hasOutstanding = false;
        $obligationsCount = 0;

        if (str_contains($normId, 'WORK-STUDY-OBLIGATION')) {
            $hasOutstanding = true;
            $obligationsCount = 1;
            $records[] = new OfficeRecordItem(
                recordType: 'WORK_STUDY_CONTRACT',
                itemIdentifier: 'HR-WS-2025-19',
                itemTitle: 'Campus ICT Work-Study Assistant — Missing Handover Form & Timesheet',
                status: 'OUTSTANDING',
                obligationAmount: 0.00,
                issueDate: '2025-10-01',
                dueDate: '2026-01-30',
                returnDate: null,
                rawPayload: ['supervisor' => 'ICT Director', 'unreturned_badge' => true]
            );
        } else {
            $records[] = new OfficeRecordItem(
                recordType: 'HR_STATUS',
                itemIdentifier: 'HR-REG-CLR',
                itemTitle: 'Student Work-Study & Graduate Assistant Register — Record Clear',
                status: 'CLEAR',
                obligationAmount: 0.00,
                issueDate: '2026-01-10',
                dueDate: null,
                returnDate: '2026-01-15',
                rawPayload: ['work_study_enrolled' => false]
            );
        }

        $durationMs = (int)round((microtime(true) - $startTime) * 1000);
        $this->logSync($normId, 'SUCCESS', count($records), $durationMs);

        $status = $hasOutstanding ? StudentVerificationResult::STATUS_OUTSTANDING : StudentVerificationResult::STATUS_CLEAR;
        $headline = $hasOutstanding
            ? "HUMAN RESOURCE: OUTSTANDING ({$obligationsCount} unfulfilled student work-study obligation(s))"
            : "NO STUDENT WORK-STUDY LIABILITIES OR OUTSTANDING HR COMMITMENTS.";

        return new StudentVerificationResult(
            sourceCode: $this->sourceCode,
            sourceSystemName: $this->systemName,
            studentId: $normId,
            verificationStatus: $status,
            obligationsCount: $obligationsCount,
            summaryHeadline: $headline,
            recordItems: $records,
            sourceReferenceCode: 'HR-WS-' . substr(md5($normId), 0, 8)
        );
    }
}
