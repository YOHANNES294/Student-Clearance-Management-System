<?php

declare(strict_types=1);

namespace App\Services\Integrations\Connectors;

use App\Services\Integrations\DTOs\OfficeRecordItem;
use App\Services\Integrations\DTOs\StudentVerificationResult;

/**
 * OFFICE 4 — FINANCE / ACCOUNTANT CONNECTOR
 * Retrieves tuition balances, outstanding fees, payment history, settlement status.
 */
class FinanceAccountantConnector extends BaseOfficeConnector
{
    protected string $sourceCode = 'OFFICE_FINANCE_SYS';
    protected string $systemName = 'Student Tuition & Accounts Receivable ERP';
    protected ?int $officeSequence = 4;

    public function fetchStudentRecords(string $studentId, array $context = []): StudentVerificationResult
    {
        $startTime = microtime(true);
        $normId = strtoupper(trim($studentId));
        $records = [];
        $hasOutstanding = false;
        $obligationsCount = 0;

        if (str_contains($normId, 'TUITION-DUE') || str_contains($normId, 'DEMO-FINANCE')) {
            $hasOutstanding = true;
            $obligationsCount = 1;

            $records[] = new OfficeRecordItem(
                recordType: 'TUITION_BALANCE',
                itemIdentifier: 'FIN-BAL-2026-08',
                itemTitle: 'Semester II Tuition Fee Balance',
                status: 'OUTSTANDING',
                obligationAmount: 3450.00,
                issueDate: '2026-01-05',
                dueDate: '2026-02-15',
                returnDate: null,
                rawPayload: ['semester' => 'II', 'academic_year' => '2025/2026', 'currency' => 'ETB']
            );
        } else {
            $records[] = new OfficeRecordItem(
                recordType: 'TUITION_SETTLEMENT',
                itemIdentifier: 'FIN-SET-2026-01',
                itemTitle: 'Undergraduate Tuition Account (All Semesters Fully Settled)',
                status: 'CLEAR',
                obligationAmount: 0.00,
                issueDate: '2025-09-01',
                dueDate: null,
                returnDate: '2026-01-20',
                rawPayload: ['balance' => 0.00, 'ledger_status' => 'BALANCED']
            );
        }

        $durationMs = (int)round((microtime(true) - $startTime) * 1000);
        $this->logSync($normId, 'SUCCESS', count($records), $durationMs);

        $status = $hasOutstanding ? StudentVerificationResult::STATUS_OUTSTANDING : StudentVerificationResult::STATUS_CLEAR;
        $headline = $hasOutstanding
            ? "FINANCE OFFICE: OUTSTANDING (Outstanding balance: 3,450.00 ETB)"
            : "TUITION FEES FULLY SETTLED — NO OUTSTANDING FINANCIAL OBLIGATIONS.";

        return new StudentVerificationResult(
            sourceCode: $this->sourceCode,
            sourceSystemName: $this->systemName,
            studentId: $normId,
            verificationStatus: $status,
            obligationsCount: $obligationsCount,
            summaryHeadline: $headline,
            recordItems: $records,
            sourceReferenceCode: 'FIN-AR-' . substr(md5($normId), 0, 8),
            metadata: ['currency' => 'ETB', 'account_status' => $hasOutstanding ? 'ARREARS' : 'CLEARED']
        );
    }
}
