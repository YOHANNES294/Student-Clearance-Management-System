<?php

declare(strict_types=1);

namespace App\Services\Integrations\Connectors;

use App\Services\Integrations\DTOs\OfficeRecordItem;
use App\Services\Integrations\DTOs\StudentVerificationResult;

/**
 * OFFICE 8 — GENERAL STORE CONNECTOR
 * Borrowed equipment, borrowed materials, inventory assignments, unreturned property.
 */
class GeneralStoreConnector extends BaseOfficeConnector
{
    protected string $sourceCode = 'OFFICE_STORE_SYS';
    protected string $systemName = 'General Store & Campus Equipment Inventory System';
    protected ?int $officeSequence = 8;

    public function fetchStudentRecords(string $studentId, array $context = []): StudentVerificationResult
    {
        $startTime = microtime(true);
        $normId = strtoupper(trim($studentId));
        $records = [];
        $hasOutstanding = false;
        $obligationsCount = 0;

        if (str_contains($normId, 'UNRETURNED-STORE') || str_contains($normId, 'DEMO-STORE')) {
            $hasOutstanding = true;
            $obligationsCount = 1;
            $records[] = new OfficeRecordItem(
                recordType: 'EQUIPMENT_LOAN',
                itemIdentifier: 'STR-EQ-4402',
                itemTitle: 'Digital Multimeter & Electronic Breadboard Kit (Physics / Electronics Lab)',
                status: 'OUTSTANDING',
                obligationAmount: 850.00,
                issueDate: '2025-11-12',
                dueDate: '2026-01-20',
                returnDate: null,
                rawPayload: ['serial_number' => 'FLUKE-87V-991', 'depot' => 'Main Warehouse']
            );
        } else {
            $records[] = new OfficeRecordItem(
                recordType: 'STORE_CLEARANCE',
                itemIdentifier: 'STR-INV-CLR',
                itemTitle: 'General Inventory Custody Record — No Unreturned Tools or Hardware',
                status: 'CLEAR',
                obligationAmount: 0.00,
                issueDate: '2026-01-10',
                dueDate: null,
                returnDate: '2026-01-18',
                rawPayload: ['warehouse' => 'Main Campus Store A', 'custodian' => 'Store Officer']
            );
        }

        $durationMs = (int)round((microtime(true) - $startTime) * 1000);
        $this->logSync($normId, 'SUCCESS', count($records), $durationMs);

        $status = $hasOutstanding ? StudentVerificationResult::STATUS_OUTSTANDING : StudentVerificationResult::STATUS_CLEAR;
        $headline = $hasOutstanding
            ? "GENERAL STORE: OUTSTANDING ({$obligationsCount} unreturned laboratory equipment/material item(s))"
            : "NO BORROWED MATERIALS OR OUTSTANDING STORE INVENTORY OBLIGATIONS.";

        return new StudentVerificationResult(
            sourceCode: $this->sourceCode,
            sourceSystemName: $this->systemName,
            studentId: $normId,
            verificationStatus: $status,
            obligationsCount: $obligationsCount,
            summaryHeadline: $headline,
            recordItems: $records,
            sourceReferenceCode: 'STR-INV-' . substr(md5($normId), 0, 8)
        );
    }
}
