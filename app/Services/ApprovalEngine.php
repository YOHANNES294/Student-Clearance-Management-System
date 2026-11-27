<?php

namespace App\Services;

use App\Helpers\I18n;
use App\Models\User;
use RuntimeException;

class ApprovalEngine
{
    public static function createClearanceRequest(
        int $studentId,
        int $clearanceTypeId,
        string $reason,
        string $academicYear,
        string $semester,
        array $receiptFile
    ): array {
        // 1. Prevent duplicate active clearance requests
        $activeRequest = Database::fetchOne(
            "SELECT id, request_number, status FROM clearance_requests 
             WHERE student_id = :sid AND status NOT IN ('COMPLETED', 'CANCELLED') LIMIT 1",
            ['sid' => $studentId]
        );

        if ($activeRequest) {
            throw new RuntimeException(I18n::trans('active_request_exists') . " (Active Request: #{$activeRequest['request_number']})");
        }

        // 2. Fetch all 15 offices ordered by sequence
        $offices = Database::query("SELECT id, sequence_number, name FROM offices WHERE is_active = 1 ORDER BY sequence_number ASC");
        if (count($offices) !== 15) {
            throw new RuntimeException("Institutional setup error: Expected 15 active offices, found " . count($offices));
        }

        return Database::transaction(function () use ($studentId, $clearanceTypeId, $reason, $academicYear, $semester, $receiptFile, $offices) {
            // Generate unique clearance request number e.g. CR-2026-98124
            $requestNumber = 'CR-' . date('Y') . '-' . str_pad((string)random_int(10000, 99999), 5, '0', STR_PAD_LEFT);

            Database::execute(
                "INSERT INTO clearance_requests (
                    request_number, student_id, clearance_type_id, academic_year, semester, reason, 
                    current_office_sequence, status, declaration_accepted, submitted_at, created_at
                ) VALUES (
                    :rnum, :sid, :ctid, :ay, :sem, :rsn, 
                    1, 'SUBMITTED', 1, :sat, :cat
                )",
                [
                    'rnum' => $requestNumber,
                    'sid' => $studentId,
                    'ctid' => $clearanceTypeId,
                    'ay' => $academicYear,
                    'sem' => $semester,
                    'rsn' => trim($reason),
                    'sat' => date('Y-m-d H:i:s'),
                    'cat' => date('Y-m-d H:i:s'),
                ]
            );

            $requestId = (int)Database::lastInsertId();

            // Store payment receipt in private storage
            ReceiptService::store($receiptFile, $requestId);

            // Create exactly 15 approval stages
            foreach ($offices as $office) {
                $seq = (int)$office['sequence_number'];
                $initialStatus = ($seq === 1) ? 'PENDING' : 'LOCKED';

                Database::execute(
                    "INSERT INTO clearance_approvals (
                        clearance_request_id, office_id, sequence_number, status, created_at
                    ) VALUES (
                        :crid, :oid, :seq, :st, :cat
                    )",
                    [
                        'crid' => $requestId,
                        'oid' => $office['id'],
                        'seq' => $seq,
                        'st' => $initialStatus,
                        'cat' => date('Y-m-d H:i:s'),
                    ]
                );
            }

            // Log submission into approval_history
            Database::execute(
                "INSERT INTO approval_history (clearance_request_id, office_id, sequence_number, action, notes, created_at) 
                 VALUES (:crid, :oid, 1, 'SUBMITTED', 'Clearance request submitted by student and routed to Record Office', :cat)",
                [
                    'crid' => $requestId,
                    'oid' => $offices[0]['id'],
                    'cat' => date('Y-m-d H:i:s'),
                ]
            );

            // Notify Student
            $studentUser = Database::fetchOne("SELECT user_id FROM students WHERE id = :sid LIMIT 1", ['sid' => $studentId]);
            if ($studentUser) {
                Database::execute(
                    "INSERT INTO notifications (user_id, title, message, link, is_read, created_at) 
                     VALUES (:uid, :title, :msg, :link, 0, :cat)",
                    [
                        'uid' => $studentUser['user_id'],
                        'title' => 'Clearance Request Submitted',
                        'msg' => "Your request #{$requestNumber} has been received and is waiting for review at Step 1: Record Office.",
                        'link' => "/clearance/track/{$requestId}",
                        'cat' => date('Y-m-d H:i:s'),
                    ]
                );
            }

            AuditService::log('CLEARANCE_REQUEST_CREATED', 'clearance_request', $requestId, "Request #{$requestNumber}");

            // Automatically trigger relevant institutional office data retrieval & snapshot initialization
            try {
                \App\Services\Integrations\OfficeDataIntegrationService::initializeClearanceSnapshots($requestId, $studentId);
            } catch (\Throwable $e) {
                error_log("Institutional integration initialization warning: " . $e->getMessage());
            }

            return [
                'id' => $requestId,
                'request_number' => $requestNumber,
            ];
        });
    }

    public static function approveStage(int $requestId, int $staffUserId, ?string $comments = null): array
    {
        return Database::transaction(function () use ($requestId, $staffUserId, $comments) {
            $req = Database::fetchOne(
                "SELECT cr.*, s.user_id as student_user_id, s.department_id as student_dept_id, ct.name as clearance_type_name 
                 FROM clearance_requests cr 
                 JOIN students s ON cr.student_id = s.id 
                 JOIN clearance_types ct ON cr.clearance_type_id = ct.id 
                 WHERE cr.id = :id FOR UPDATE",
                ['id' => $requestId]
            );

            if (!$req) {
                throw new RuntimeException("Clearance request not found.");
            }

            if (in_array($req['status'], ['REJECTED', 'COMPLETED', 'CANCELLED'], true)) {
                throw new RuntimeException("Cannot approve request with status: " . $req['status']);
            }

            $currentSeq = (int)$req['current_office_sequence'];

            // Fetch approval row for current sequence
            $currentApproval = Database::fetchOne(
                "SELECT ca.*, o.name as office_name, o.code as office_code 
                 FROM clearance_approvals ca 
                 JOIN offices o ON ca.office_id = o.id 
                 WHERE ca.clearance_request_id = :crid AND ca.sequence_number = :seq FOR UPDATE",
                ['crid' => $requestId, 'seq' => $currentSeq]
            );

            if (!$currentApproval || $currentApproval['status'] !== 'PENDING') {
                throw new RuntimeException("Stage {$currentSeq} is not currently in PENDING state.");
            }

            // Verify staff permission
            self::assertStaffCanActOnOffice($staffUserId, (int)$currentApproval['office_id'], $currentSeq, (int)$req['student_dept_id']);

            $now = date('Y-m-d H:i:s');

            // 1. Update current approval row to APPROVED
            Database::execute(
                "UPDATE clearance_approvals 
                 SET status = 'APPROVED', acted_by_user_id = :uid, comments = :com, decision_at = :now, updated_at = :now 
                 WHERE id = :id",
                [
                    'uid' => $staffUserId,
                    'com' => $comments,
                    'now' => $now,
                    'id' => $currentApproval['id'],
                ]
            );

            // 2. Add to approval history
            Database::execute(
                "INSERT INTO approval_history (clearance_request_id, office_id, sequence_number, action, acted_by_user_id, notes, created_at) 
                 VALUES (:crid, :oid, :seq, 'APPROVED', :uid, :notes, :cat)",
                [
                    'crid' => $requestId,
                    'oid' => $currentApproval['office_id'],
                    'seq' => $currentSeq,
                    'uid' => $staffUserId,
                    'notes' => $comments ?: "Approved by " . $currentApproval['office_name'],
                    'cat' => $now,
                ]
            );

            if ($currentSeq < 15) {
                // Advance to sequence + 1
                $nextSeq = $currentSeq + 1;

                Database::execute(
                    "UPDATE clearance_approvals 
                     SET status = 'PENDING', updated_at = :now 
                     WHERE clearance_request_id = :crid AND sequence_number = :nextSeq",
                    ['now' => $now, 'crid' => $requestId, 'nextSeq' => $nextSeq]
                );

                Database::execute(
                    "UPDATE clearance_requests 
                     SET current_office_sequence = :nextSeq, status = 'IN_PROGRESS', updated_at = :now 
                     WHERE id = :id",
                    ['nextSeq' => $nextSeq, 'now' => $now, 'id' => $requestId]
                );

                $nextOffice = Database::fetchOne("SELECT name FROM offices WHERE sequence_number = :seq LIMIT 1", ['seq' => $nextSeq]);
                $nextOfficeName = $nextOffice['name'] ?? "Office #{$nextSeq}";

                // Send notification to student
                Database::execute(
                    "INSERT INTO notifications (user_id, title, message, link, is_read, created_at) 
                     VALUES (:uid, :title, :msg, :link, 0, :cat)",
                    [
                        'uid' => $req['student_user_id'],
                        'title' => "Step {$currentSeq} Approved: {$currentApproval['office_name']}",
                        'msg' => "Your clearance has been signed by {$currentApproval['office_name']} and moved forward to Step {$nextSeq}: {$nextOfficeName}.",
                        'link' => "/clearance/track/{$requestId}",
                        'cat' => $now,
                    ]
                );

                AuditService::log('CLEARANCE_STAGE_APPROVED', 'clearance_approval', (int)$currentApproval['id'], "Step {$currentSeq} approved. Advanced to Step {$nextSeq}.");

                return [
                    'completed' => false,
                    'approved_stage' => $currentSeq,
                    'next_stage' => $nextSeq,
                    'message' => "Clearance step {$currentSeq} approved and forwarded to {$nextOfficeName}.",
                ];
            } else {
                // All 15 Offices Approved! Generate Certificate
                Database::execute(
                    "UPDATE clearance_requests 
                     SET status = 'COMPLETED', completed_at = :now, updated_at = :now 
                     WHERE id = :id",
                    ['now' => $now, 'id' => $requestId]
                );

                $cert = CertificateService::generate($requestId, (int)$req['student_id']);

                // Notify student of certificate availability
                Database::execute(
                    "INSERT INTO notifications (user_id, title, message, link, is_read, created_at) 
                     VALUES (:uid, :title, :msg, :link, 0, :cat)",
                    [
                        'uid' => $req['student_user_id'],
                        'title' => '🎉 Clearance Complete & Certificate Issued!',
                        'msg' => "Congratulations! All 15 clearance offices have signed off. Your official Clearance Certificate (#{$cert['certificate_number']}) is now available to download and print.",
                        'link' => "/clearance/certificate/{$requestId}",
                        'cat' => $now,
                    ]
                );

                AuditService::log('CLEARANCE_COMPLETED', 'clearance_request', $requestId, "All 15 stages completed. Certificate #{$cert['certificate_number']} issued.");

                return [
                    'completed' => true,
                    'approved_stage' => 15,
                    'certificate_number' => $cert['certificate_number'],
                    'message' => 'All 15 clearance offices have approved. Clearance is complete and official certificate generated.',
                ];
            }
        });
    }

    public static function rejectStage(int $requestId, int $staffUserId, string $reason, ?string $comments = null): array
    {
        $reason = trim($reason);
        if (empty($reason)) {
            throw new RuntimeException(I18n::trans('rejection_reason') . " is mandatory.");
        }

        return Database::transaction(function () use ($requestId, $staffUserId, $reason, $comments) {
            $req = Database::fetchOne(
                "SELECT cr.*, s.user_id as student_user_id, s.department_id as student_dept_id 
                 FROM clearance_requests cr 
                 JOIN students s ON cr.student_id = s.id 
                 WHERE cr.id = :id FOR UPDATE",
                ['id' => $requestId]
            );

            if (!$req) {
                throw new RuntimeException("Clearance request not found.");
            }

            $currentSeq = (int)$req['current_office_sequence'];

            $currentApproval = Database::fetchOne(
                "SELECT ca.*, o.name as office_name 
                 FROM clearance_approvals ca 
                 JOIN offices o ON ca.office_id = o.id 
                 WHERE ca.clearance_request_id = :crid AND ca.sequence_number = :seq FOR UPDATE",
                ['crid' => $requestId, 'seq' => $currentSeq]
            );

            if (!$currentApproval || $currentApproval['status'] !== 'PENDING') {
                throw new RuntimeException("Stage {$currentSeq} is not currently in PENDING state.");
            }

            self::assertStaffCanActOnOffice($staffUserId, (int)$currentApproval['office_id'], $currentSeq, (int)$req['student_dept_id']);

            $now = date('Y-m-d H:i:s');

            // 1. Mark stage REJECTED
            Database::execute(
                "UPDATE clearance_approvals 
                 SET status = 'REJECTED', acted_by_user_id = :uid, rejection_reason = :rsn, comments = :com, decision_at = :now, updated_at = :now 
                 WHERE id = :id",
                [
                    'uid' => $staffUserId,
                    'rsn' => $reason,
                    'com' => $comments,
                    'now' => $now,
                    'id' => $currentApproval['id'],
                ]
            );

            // 2. Mark request REJECTED
            Database::execute(
                "UPDATE clearance_requests 
                 SET status = 'REJECTED', updated_at = :now 
                 WHERE id = :id",
                ['now' => $now, 'id' => $requestId]
            );

            // 3. Log to approval history
            Database::execute(
                "INSERT INTO approval_history (clearance_request_id, office_id, sequence_number, action, acted_by_user_id, notes, created_at) 
                 VALUES (:crid, :oid, :seq, 'REJECTED', :uid, :notes, :cat)",
                [
                    'crid' => $requestId,
                    'oid' => $currentApproval['office_id'],
                    'seq' => $currentSeq,
                    'uid' => $staffUserId,
                    'notes' => "Rejected at {$currentApproval['office_name']}. Reason: {$reason}",
                    'cat' => $now,
                ]
            );

            // 4. Send notification to student
            Database::execute(
                "INSERT INTO notifications (user_id, title, message, link, is_read, created_at) 
                 VALUES (:uid, :title, :msg, :link, 0, :cat)",
                [
                    'uid' => $req['student_user_id'],
                    'title' => "⚠️ Clearance Rejected at {$currentApproval['office_name']}",
                    'msg' => "Your clearance was rejected at Step {$currentSeq} ({$currentApproval['office_name']}). Reason: {$reason}. You may resolve the issue and resubmit, or file a formal appeal.",
                    'link' => "/clearance/track/{$requestId}",
                    'cat' => $now,
                ]
            );

            AuditService::log('CLEARANCE_STAGE_REJECTED', 'clearance_approval', (int)$currentApproval['id'], "Rejected at Step {$currentSeq}. Reason: {$reason}");

            return [
                'rejected_stage' => $currentSeq,
                'office_name' => $currentApproval['office_name'],
                'reason' => $reason,
            ];
        });
    }

    public static function resubmit(int $requestId, int $studentId, string $explanation, ?array $newReceiptFile = null): void
    {
        $explanation = trim($explanation);
        if (empty($explanation)) {
            throw new RuntimeException("Resubmission explanation is required.");
        }

        Database::transaction(function () use ($requestId, $studentId, $explanation, $newReceiptFile) {
            $req = Database::fetchOne(
                "SELECT cr.*, s.user_id as student_user_id 
                 FROM clearance_requests cr 
                 JOIN students s ON cr.student_id = s.id 
                 WHERE cr.id = :id AND cr.student_id = :sid FOR UPDATE",
                ['id' => $requestId, 'sid' => $studentId]
            );

            if (!$req || $req['status'] !== 'REJECTED') {
                throw new RuntimeException("Only rejected clearance requests can be resubmitted.");
            }

            $currentSeq = (int)$req['current_office_sequence'];
            $now = date('Y-m-d H:i:s');

            $newReceiptId = null;
            if ($newReceiptFile && !empty($newReceiptFile['tmp_name'])) {
                $stored = ReceiptService::store($newReceiptFile, $requestId);
                $newReceiptId = $stored['id'];
            }

            // Log resubmission record
            Database::execute(
                "INSERT INTO clearance_resubmissions (clearance_request_id, student_id, explanation, new_receipt_id, submitted_at) 
                 VALUES (:crid, :sid, :exp, :nrid, :now)",
                [
                    'crid' => $requestId,
                    'sid' => $studentId,
                    'exp' => $explanation,
                    'nrid' => $newReceiptId,
                    'now' => $now,
                ]
            );

            // Reopen the rejected office to PENDING
            Database::execute(
                "UPDATE clearance_approvals 
                 SET status = 'PENDING', rejection_reason = NULL, comments = CONCAT(IFNULL(comments, ''), '\n[Resubmission: ', :exp, ']'), updated_at = :now 
                 WHERE clearance_request_id = :crid AND sequence_number = :seq",
                [
                    'exp' => $explanation,
                    'now' => $now,
                    'crid' => $requestId,
                    'seq' => $currentSeq,
                ]
            );

            // Update request status to IN_PROGRESS
            Database::execute(
                "UPDATE clearance_requests 
                 SET status = 'IN_PROGRESS', updated_at = :now 
                 WHERE id = :id",
                ['now' => $now, 'id' => $requestId]
            );

            // Record to history
            Database::execute(
                "INSERT INTO approval_history (clearance_request_id, office_id, sequence_number, action, notes, created_at) 
                 VALUES (:crid, (SELECT office_id FROM clearance_approvals WHERE clearance_request_id = :crid AND sequence_number = :seq), :seq, 'RESUBMITTED', :notes, :now)",
                [
                    'crid' => $requestId,
                    'seq' => $currentSeq,
                    'notes' => "Student resubmitted request. Explanation: {$explanation}",
                    'now' => $now,
                ]
            );

            AuditService::log('CLEARANCE_RESUBMITTED', 'clearance_request', $requestId, "Resubmitted at Step {$currentSeq}");
        });
    }

    private static function assertStaffCanActOnOffice(int $staffUserId, int $officeId, int $sequenceNumber, int $studentDeptId): void
    {
        $user = User::findById($staffUserId);
        if (!$user) {
            throw new RuntimeException("Unauthorized: Staff user not found.");
        }

        // System Admin and Registrar Head have authorized override
        if ($user['role'] === 'admin' || $user['role'] === 'registrar') {
            return;
        }

        if ($user['role'] !== 'office_staff') {
            throw new RuntimeException("Unauthorized: User does not have office staff credentials.");
        }

        $assignment = Database::fetchOne(
            "SELECT * FROM staff_offices WHERE user_id = :uid AND office_id = :oid LIMIT 1",
            ['uid' => $staffUserId, 'oid' => $officeId]
        );

        if (!$assignment) {
            throw new RuntimeException("Unauthorized: You are not assigned to sign for this office.");
        }

        // If Office sequence 10 (Department Head), enforce department matching
        if ($sequenceNumber === 10) {
            $staffDeptId = $assignment['department_id'] ? (int)$assignment['department_id'] : null;
            if ($staffDeptId !== null && $staffDeptId !== $studentDeptId) {
                throw new RuntimeException("Unauthorized: Department Head can only clear students belonging to their own department.");
            }
        }
    }
}
