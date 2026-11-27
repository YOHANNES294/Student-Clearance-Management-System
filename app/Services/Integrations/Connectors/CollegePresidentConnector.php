<?php

declare(strict_types=1);

namespace App\Services\Integrations\Connectors;

use App\Services\Integrations\DTOs\OfficeRecordItem;
use App\Services\Integrations\DTOs\StudentVerificationResult;

/**
 * OFFICE 14 — COLLEGE PRESIDENT CONNECTOR
 * Institutional executive approval information, presidential sign-off requirements.
 */
class CollegePresidentConnector extends BaseOfficeConnector
{
    protected string $sourceCode = 'OFFICE_PRESIDENT_SYS';
    protected string $systemName = 'College President Executive Clearance Registry';
    protected ?int $officeSequence = 14;

    public function fetchStudentRecords(string $studentId, array $context = []): StudentVerificationResult
    {
        $startTime = microtime(true);
        $normId = strtoupper(trim($studentId));
        $records = [];

        $records[] = new OfficeRecordItem(
            recordType: 'PRESIDENTIAL_REVIEW',
            itemIdentifier: 'PRES-REV-2026',
            itemTitle: 'Office of the President Institutional Verification & Quality Review',
            status: 'CLEAR',
            obligationAmount: 0.0,
            issueDate: '2026-01-22',
            dueDate: null,
            returnDate: '2026-01-25',
            rawPayload: ['presidential_seal' => 'AFFIXED', 'status' => 'APPROVED']
        );

        $durationMs = (int)round((microtime(true) - $startTime) * 1000);
        $this->logSync($normId, 'SUCCESS', count($records), $durationMs);

        return new StudentVerificationResult(
            sourceCode: $this->sourceCode,
            sourceSystemName: $this->systemName,
            studentId: $normId,
            verificationStatus: StudentVerificationResult::STATUS_CLEAR,
            obligationsCount: 0,
            summaryHeadline: "COLLEGE PRESIDENT EXECUTIVE CLEARANCE CONFIRMED.",
            recordItems: $records,
            sourceReferenceCode: 'PRES-REV-' . substr(md5($normId), 0, 8)
        );
    }
}
