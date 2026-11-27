<?php

declare(strict_types=1);

namespace App\Services\Integrations\Connectors;

use App\Services\Integrations\DTOs\OfficeRecordItem;
use App\Services\Integrations\DTOs\StudentVerificationResult;

/**
 * OFFICE 5 — FINANCE HEAD CONNECTOR
 * Retrieves financial verification audit, cost-sharing audit, and executive financial approval requirements.
 */
class FinanceHeadConnector extends BaseOfficeConnector
{
    protected string $sourceCode = 'OFFICE_FINANCE_HEAD_SYS';
    protected string $systemName = 'Finance Executive Audit Sign-off Platform';
    protected ?int $officeSequence = 5;

    public function fetchStudentRecords(string $studentId, array $context = []): StudentVerificationResult
    {
        $startTime = microtime(true);
        $normId = strtoupper(trim($studentId));
        $records = [];
        $hasOutstanding = false;
        $obligationsCount = 0;

        $records[] = new OfficeRecordItem(
            recordType: 'COST_SHARING_AUDIT',
            itemIdentifier: 'FIN-AUD-CS-01',
            itemTitle: 'National Cost-Sharing Beneficiary Clearance Verification',
            status: 'CLEAR',
            obligationAmount: 0.00,
            issueDate: '2026-01-10',
            dueDate: null,
            returnDate: '2026-01-18',
            rawPayload: ['form_reference' => 'CS-FORM-882', 'beneficiary_status' => 'VERIFIED']
        );

        $records[] = new OfficeRecordItem(
            recordType: 'EXECUTIVE_AUDIT',
            itemIdentifier: 'FIN-EXEC-01',
            itemTitle: 'Internal Audit Clearance & Final Fee Reconciliation Sign-Off',
            status: 'CLEAR',
            obligationAmount: 0.00,
            issueDate: '2026-01-18',
            dueDate: null,
            returnDate: '2026-01-20',
            rawPayload: ['audit_flag' => 'CLEARED']
        );

        $durationMs = (int)round((microtime(true) - $startTime) * 1000);
        $this->logSync($normId, 'SUCCESS', count($records), $durationMs);

        return new StudentVerificationResult(
            sourceCode: $this->sourceCode,
            sourceSystemName: $this->systemName,
            studentId: $normId,
            verificationStatus: StudentVerificationResult::STATUS_CLEAR,
            obligationsCount: 0,
            summaryHeadline: "FINANCIAL EXECUTIVE AUDIT VERIFIED & READY FOR FINAL SIGN-OFF.",
            recordItems: $records,
            sourceReferenceCode: 'FIN-AUD-' . substr(md5($normId), 0, 8)
        );
    }
}
