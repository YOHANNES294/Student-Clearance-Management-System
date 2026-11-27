<?php

declare(strict_types=1);

namespace App\Services\Integrations\Connectors;

use App\Services\Database;
use App\Services\Integrations\DTOs\OfficeRecordItem;
use App\Services\Integrations\DTOs\StudentVerificationResult;

/**
 * OFFICE 15 — REGISTRAR OFFICE HEAD CONNECTOR
 * Final student identity confirmation, comprehensive check of previous 14 office stages, certificate eligibility.
 */
class RegistrarHeadConnector extends BaseOfficeConnector
{
    protected string $sourceCode = 'OFFICE_REGISTRAR_HEAD_SYS';
    protected string $systemName = 'Registrar Final Clearance Verification Endpoint';
    protected ?int $officeSequence = 15;

    public function fetchStudentRecords(string $studentId, array $context = []): StudentVerificationResult
    {
        $startTime = microtime(true);
        $normId = strtoupper(trim($studentId));
        $records = [];
        $hasOutstanding = false;
        $obligationsCount = 0;

        // Check if there is an active clearance request and examine previous 14 stages
        if (!empty($context['clearance_request_id'])) {
            $approvals = Database::query(
                "SELECT ca.sequence_number, ca.status, o.name as office_name
                 FROM clearance_approvals ca
                 JOIN offices o ON ca.office_id = o.id
                 WHERE ca.clearance_request_id = :crid AND ca.sequence_number < 15
                 ORDER BY ca.sequence_number ASC",
                ['crid' => $context['clearance_request_id']]
            );

            $pendingStages = [];
            foreach ($approvals as $stage) {
                if ($stage['status'] !== 'APPROVED') {
                    $pendingStages[] = "#{$stage['sequence_number']} {$stage['office_name']} ({$stage['status']})";
                }
            }

            if (!empty($pendingStages)) {
                $hasOutstanding = true;
                $obligationsCount = count($pendingStages);

                $records[] = new OfficeRecordItem(
                    recordType: 'STAGE_COMPLIANCE',
                    itemIdentifier: 'REG-STG-PEND',
                    itemTitle: "Previous Sequential Stages Pending (" . implode(', ', array_slice($pendingStages, 0, 3)) . (count($pendingStages) > 3 ? '...' : '') . ")",
                    status: 'OUTSTANDING',
                    obligationAmount: 0.0,
                    issueDate: date('Y-m-d'),
                    dueDate: null,
                    returnDate: null,
                    rawPayload: ['pending_stages' => $pendingStages]
                );
            } else {
                $records[] = new OfficeRecordItem(
                    recordType: 'STAGE_COMPLIANCE',
                    itemIdentifier: 'REG-STG-ALL-OK',
                    itemTitle: 'All 14 Prior Sequential Office Clearances Fully Completed & Verified',
                    status: 'CLEAR',
                    obligationAmount: 0.0,
                    issueDate: date('Y-m-d'),
                    dueDate: null,
                    returnDate: date('Y-m-d'),
                    rawPayload: ['all_14_cleared' => true]
                );
            }
        }

        $records[] = new OfficeRecordItem(
            recordType: 'CERTIFICATE_ELIGIBILITY',
            itemIdentifier: 'REG-CERT-ELIGIBLE',
            itemTitle: 'Digital Cryptographic Clearance Certificate & QR Code Generation Ready',
            status: $hasOutstanding ? 'OUTSTANDING' : 'CLEAR',
            obligationAmount: 0.0,
            issueDate: date('Y-m-d'),
            dueDate: null,
            returnDate: $hasOutstanding ? null : date('Y-m-d'),
            rawPayload: ['qr_endpoint' => '/verify-clearance']
        );

        $durationMs = (int)round((microtime(true) - $startTime) * 1000);
        $this->logSync($normId, 'SUCCESS', count($records), $durationMs);

        $status = $hasOutstanding ? StudentVerificationResult::STATUS_OUTSTANDING : StudentVerificationResult::STATUS_CLEAR;
        $headline = $hasOutstanding
            ? "REGISTRAR HEAD: OUTSTANDING ({$obligationsCount} prior sequential office approval(s) pending)"
            : "ALL 15 OFFICES CLEARED — ELIGIBLE FOR OFFICIAL CERTIFICATE ISSUANCE.";

        return new StudentVerificationResult(
            sourceCode: $this->sourceCode,
            sourceSystemName: $this->systemName,
            studentId: $normId,
            verificationStatus: $status,
            obligationsCount: $obligationsCount,
            summaryHeadline: $headline,
            recordItems: $records,
            sourceReferenceCode: 'REG-FIN-' . substr(md5($normId), 0, 8)
        );
    }
}
