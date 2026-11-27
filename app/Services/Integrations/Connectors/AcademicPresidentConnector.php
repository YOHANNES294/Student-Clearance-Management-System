<?php

declare(strict_types=1);

namespace App\Services\Integrations\Connectors;

use App\Services\Integrations\DTOs\OfficeRecordItem;
use App\Services\Integrations\DTOs\StudentVerificationResult;

/**
 * OFFICE 11 — ACADEMIC PRESIDENT CONNECTOR
 * Academic completion information, senate endorsement status, academic issues.
 */
class AcademicPresidentConnector extends BaseOfficeConnector
{
    protected string $sourceCode = 'OFFICE_ACADEMIC_VP_SYS';
    protected string $systemName = 'Academic Vice President Executive Review System';
    protected ?int $officeSequence = 11;

    public function fetchStudentRecords(string $studentId, array $context = []): StudentVerificationResult
    {
        $startTime = microtime(true);
        $normId = strtoupper(trim($studentId));
        $records = [];
        $hasOutstanding = false;
        $obligationsCount = 0;

        $records[] = new OfficeRecordItem(
            recordType: 'SENATE_ENDORSEMENT',
            itemIdentifier: 'ACAD-SEN-2026',
            itemTitle: 'Academic Commission / Senate Endorsement for Degree Conferral',
            status: 'CLEAR',
            obligationAmount: 0.0,
            issueDate: '2026-01-20',
            dueDate: null,
            returnDate: '2026-01-25',
            rawPayload: ['senate_session' => '2026-Q1', 'recommendation' => 'CONFER_DEGREE']
        );

        $durationMs = (int)round((microtime(true) - $startTime) * 1000);
        $this->logSync($normId, 'SUCCESS', count($records), $durationMs);

        return new StudentVerificationResult(
            sourceCode: $this->sourceCode,
            sourceSystemName: $this->systemName,
            studentId: $normId,
            verificationStatus: StudentVerificationResult::STATUS_CLEAR,
            obligationsCount: 0,
            summaryHeadline: "ACADEMIC COMMISSION & SENATE DEGREE ELIGIBILITY CONFIRMED.",
            recordItems: $records,
            sourceReferenceCode: 'AVP-SEN-' . substr(md5($normId), 0, 8)
        );
    }
}
