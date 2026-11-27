<?php

declare(strict_types=1);

namespace App\Services\Integrations\Connectors;

use App\Services\Integrations\DTOs\OfficeRecordItem;
use App\Services\Integrations\DTOs\StudentVerificationResult;

/**
 * OFFICE 6 — ADMINISTRATION / FINANCE CONNECTOR
 * Assigned assets, office property assigned to students, unreturned administrative assets.
 */
class AdminFinanceConnector extends BaseOfficeConnector
{
    protected string $sourceCode = 'OFFICE_ADMIN_FINANCE_SYS';
    protected string $systemName = 'Institutional Assets & Administrative Property Registry';
    protected ?int $officeSequence = 6;

    public function fetchStudentRecords(string $studentId, array $context = []): StudentVerificationResult
    {
        $startTime = microtime(true);
        $normId = strtoupper(trim($studentId));
        $records = [];
        $hasOutstanding = false;
        $obligationsCount = 0;

        if (str_contains($normId, 'UNRETURNED-ASSET')) {
            $hasOutstanding = true;
            $obligationsCount = 1;
            $records[] = new OfficeRecordItem(
                recordType: 'PROPERTY_ASSIGNMENT',
                itemIdentifier: 'PROP-ADM-88',
                itemTitle: 'Campus Vehicle Access Transponder / Parking Pass',
                status: 'OUTSTANDING',
                obligationAmount: 300.00,
                issueDate: '2025-10-01',
                dueDate: '2026-02-01',
                returnDate: null,
                rawPayload: ['tag' => 'TAG-AMB-8812']
            );
        } else {
            $records[] = new OfficeRecordItem(
                recordType: 'ID_CARD_STATUS',
                itemIdentifier: 'ASSET-ID-CARD',
                itemTitle: 'Student Identification Card Surrendered to Admin Office',
                status: 'CLEAR',
                obligationAmount: 0.00,
                issueDate: '2023-09-10',
                dueDate: null,
                returnDate: '2026-01-15',
                rawPayload: ['condition' => 'SURRENDERED']
            );
        }

        $durationMs = (int)round((microtime(true) - $startTime) * 1000);
        $this->logSync($normId, 'SUCCESS', count($records), $durationMs);

        $status = $hasOutstanding ? StudentVerificationResult::STATUS_OUTSTANDING : StudentVerificationResult::STATUS_CLEAR;
        $headline = $hasOutstanding
            ? "ADMINISTRATION: OUTSTANDING ({$obligationsCount} unreturned administrative property asset(s))"
            : "NO UNRETURNED CAMPUS ASSETS OR ADMINISTRATIVE PROPERTY.";

        return new StudentVerificationResult(
            sourceCode: $this->sourceCode,
            sourceSystemName: $this->systemName,
            studentId: $normId,
            verificationStatus: $status,
            obligationsCount: $obligationsCount,
            summaryHeadline: $headline,
            recordItems: $records,
            sourceReferenceCode: 'ADM-AST-' . substr(md5($normId), 0, 8)
        );
    }
}
