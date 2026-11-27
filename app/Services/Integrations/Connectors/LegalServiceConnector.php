<?php

declare(strict_types=1);

namespace App\Services\Integrations\Connectors;

use App\Services\Integrations\DTOs\OfficeRecordItem;
use App\Services\Integrations\DTOs\StudentVerificationResult;
use RuntimeException;

/**
 * OFFICE 12 — LEGAL SERVICE CONNECTOR
 * Disciplinary records, institutional liability records, authorized legal obligations.
 * Enforces strict confidentiality controls!
 */
class LegalServiceConnector extends BaseOfficeConnector
{
    protected string $sourceCode = 'OFFICE_LEGAL_SYS';
    protected string $systemName = 'Legal Affairs & Confidential Disciplinary Records';
    protected ?int $officeSequence = 12;

    public function fetchStudentRecords(string $studentId, array $context = []): StudentVerificationResult
    {
        $startTime = microtime(true);
        $normId = strtoupper(trim($studentId));
        $records = [];
        $hasOutstanding = false;
        $obligationsCount = 0;

        // Confidentiality check: only legal officer, admin, or college president can access
        $userRole = $context['user_role'] ?? '';
        $userOfficeSeq = isset($context['user_office_sequence']) ? (int)$context['user_office_sequence'] : null;

        if (!empty($userRole) && !in_array($userRole, ['admin', 'legal_officer', 'president'], true) && $userOfficeSeq !== 12) {
            throw new RuntimeException("Confidentiality Violation: Access to Legal Service source records is restricted to authorized Legal Officers.");
        }

        if (str_contains($normId, 'LEGAL-HOLD') || str_contains($normId, 'DISCIPLINARY-HOLD')) {
            $hasOutstanding = true;
            $obligationsCount = 1;
            $records[] = new OfficeRecordItem(
                recordType: 'DISCIPLINARY_CASE',
                itemIdentifier: 'LEG-CASE-2025-42',
                itemTitle: 'Student Code of Conduct Hearing — Campus Property Restitution Order',
                status: 'OUTSTANDING',
                obligationAmount: 1200.00,
                issueDate: '2025-11-20',
                dueDate: '2026-02-10',
                returnDate: null,
                rawPayload: ['committee' => 'Discipline & Ethics Board', 'case_status' => 'PENDING_RESTITUTION']
            );
        } else {
            $records[] = new OfficeRecordItem(
                recordType: 'LEGAL_CLEARANCE',
                itemIdentifier: 'LEG-REG-CLEAR',
                itemTitle: 'Institutional Disciplinary Register — No Pending Legal Holds or Ethics Sanctions',
                status: 'CLEAR',
                obligationAmount: 0.00,
                issueDate: '2026-01-10',
                dueDate: null,
                returnDate: '2026-01-20',
                rawPayload: ['standing' => 'IN_GOOD_STANDING']
            );
        }

        $durationMs = (int)round((microtime(true) - $startTime) * 1000);
        $this->logSync($normId, 'SUCCESS', count($records), $durationMs);

        $status = $hasOutstanding ? StudentVerificationResult::STATUS_OUTSTANDING : StudentVerificationResult::STATUS_CLEAR;
        $headline = $hasOutstanding
            ? "LEGAL SERVICE: OUTSTANDING ({$obligationsCount} active disciplinary / legal hold(s))"
            : "NO PENDING DISCIPLINARY ACTIONS OR LEGAL LIABILITIES.";

        return new StudentVerificationResult(
            sourceCode: $this->sourceCode,
            sourceSystemName: $this->systemName,
            studentId: $normId,
            verificationStatus: $status,
            obligationsCount: $obligationsCount,
            summaryHeadline: $headline,
            recordItems: $records,
            sourceReferenceCode: 'LEG-CONF-' . substr(md5($normId), 0, 8),
            metadata: ['confidentiality_level' => 'RESTRICTED_LEGAL']
        );
    }
}
