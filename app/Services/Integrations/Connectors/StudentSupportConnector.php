<?php

declare(strict_types=1);

namespace App\Services\Integrations\Connectors;

use App\Services\Integrations\DTOs\OfficeRecordItem;
use App\Services\Integrations\DTOs\StudentVerificationResult;

/**
 * OFFICE 13 — STUDENT SUPPORT CONNECTOR
 * Hostel allocation, hostel key records, student affairs obligations.
 */
class StudentSupportConnector extends BaseOfficeConnector
{
    protected string $sourceCode = 'OFFICE_STUDENT_SUPPORT_SYS';
    protected string $systemName = 'Student Affairs & Hostel Key Inventory System';
    protected ?int $officeSequence = 13;

    public function fetchStudentRecords(string $studentId, array $context = []): StudentVerificationResult
    {
        $startTime = microtime(true);
        $normId = strtoupper(trim($studentId));
        $records = [];
        $hasOutstanding = false;
        $obligationsCount = 0;

        if (str_contains($normId, 'UNRETURNED-KEY') || str_contains($normId, 'HOSTEL-HOLD')) {
            $hasOutstanding = true;
            $obligationsCount = 1;
            $records[] = new OfficeRecordItem(
                recordType: 'HOSTEL_KEY',
                itemIdentifier: 'HSTL-KEY-B4-208',
                itemTitle: 'Hostel Room Key & Dormitory Mattress (Block 4, Room 208)',
                status: 'OUTSTANDING',
                obligationAmount: 250.00,
                issueDate: '2025-09-20',
                dueDate: '2026-01-30',
                returnDate: null,
                rawPayload: ['hostel_block' => 'Block 4', 'room_number' => '208']
            );
        } else {
            $records[] = new OfficeRecordItem(
                recordType: 'HOSTEL_CLEARANCE',
                itemIdentifier: 'HSTL-CLR-ROOM',
                itemTitle: 'Dormitory Key Surrendered & Room Inspection Passed',
                status: 'CLEAR',
                obligationAmount: 0.00,
                issueDate: '2026-01-10',
                dueDate: null,
                returnDate: '2026-01-18',
                rawPayload: ['dormitory_officer' => 'Proctor Office', 'room_status' => 'VACATED']
            );
        }

        $durationMs = (int)round((microtime(true) - $startTime) * 1000);
        $this->logSync($normId, 'SUCCESS', count($records), $durationMs);

        $status = $hasOutstanding ? StudentVerificationResult::STATUS_OUTSTANDING : StudentVerificationResult::STATUS_CLEAR;
        $headline = $hasOutstanding
            ? "STUDENT SUPPORT: OUTSTANDING ({$obligationsCount} unreturned hostel key(s) or dorm items)"
            : "HOSTEL ROOM VACATED & ALL STUDENT AFFAIRS OBLIGATIONS CLEARED.";

        return new StudentVerificationResult(
            sourceCode: $this->sourceCode,
            sourceSystemName: $this->systemName,
            studentId: $normId,
            verificationStatus: $status,
            obligationsCount: $obligationsCount,
            summaryHeadline: $headline,
            recordItems: $records,
            sourceReferenceCode: 'STU-SUP-' . substr(md5($normId), 0, 8)
        );
    }
}
