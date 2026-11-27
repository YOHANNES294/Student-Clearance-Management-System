<?php

declare(strict_types=1);

namespace App\Services\Integrations\Connectors;

use App\Services\Integrations\DTOs\OfficeRecordItem;
use App\Services\Integrations\DTOs\StudentVerificationResult;

/**
 * OFFICE 3 — REGISTRAR GRADE ENCODER CONNECTOR
 * Retrieves academic grades, modular credits, incomplete grades, grade completion status.
 */
class GradeEncoderConnector extends BaseOfficeConnector
{
    protected string $sourceCode = 'OFFICE_GRADE_SYS';
    protected string $systemName = 'Registrar Grade & Modular Credit Database';
    protected ?int $officeSequence = 3;

    public function fetchStudentRecords(string $studentId, array $context = []): StudentVerificationResult
    {
        $startTime = microtime(true);
        $normId = strtoupper(trim($studentId));
        $records = [];
        $hasOutstanding = false;
        $obligationsCount = 0;

        if (str_contains($normId, 'INCOMPLETE-GRADE')) {
            $hasOutstanding = true;
            $obligationsCount = 1;

            $records[] = new OfficeRecordItem(
                recordType: 'INCOMPLETE_GRADE',
                itemIdentifier: 'CRS-CoSc412',
                itemTitle: 'Advanced Operating Systems (CoSc 412) — Grade "I" (Incomplete)',
                status: 'OUTSTANDING',
                obligationAmount: 0.0,
                issueDate: '2026-01-20',
                dueDate: '2026-03-01',
                returnDate: null,
                rawPayload: ['credits' => 4, 'instructor' => 'Dr. Birhanu T.', 'status' => 'I']
            );
        } else {
            $records[] = new OfficeRecordItem(
                recordType: 'MODULAR_CREDITS',
                itemIdentifier: 'MOD-CR-TOTAL',
                itemTitle: 'Undergraduate Modular Curriculum: 144 / 144 ECTS Credits Earned',
                status: 'CLEAR',
                obligationAmount: 0.0,
                issueDate: '2026-01-15',
                dueDate: null,
                returnDate: '2026-01-15',
                rawPayload: ['total_credits' => 144, 'cgpa' => 3.62, 'standing' => 'Distinction']
            );
        }

        $durationMs = (int)round((microtime(true) - $startTime) * 1000);
        $this->logSync($normId, 'SUCCESS', count($records), $durationMs);

        $status = $hasOutstanding ? StudentVerificationResult::STATUS_OUTSTANDING : StudentVerificationResult::STATUS_CLEAR;
        $headline = $hasOutstanding
            ? "GRADE ENCODER: OUTSTANDING ({$obligationsCount} missing or incomplete grade module(s))"
            : "ALL MODULAR GRADES ENCODED & ACADEMIC CREDITS COMPLETE.";

        return new StudentVerificationResult(
            sourceCode: $this->sourceCode,
            sourceSystemName: $this->systemName,
            studentId: $normId,
            verificationStatus: $status,
            obligationsCount: $obligationsCount,
            summaryHeadline: $headline,
            recordItems: $records,
            sourceReferenceCode: 'GRD-ENC-' . substr(md5($normId), 0, 8),
            metadata: ['curriculum_version' => 'Modular_2022', 'standing' => 'CLEAR']
        );
    }
}
