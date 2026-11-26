<?php

namespace App\Controllers;

use App\Helpers\Request;
use App\Helpers\Response;
use App\Helpers\Session;
use App\Models\User;
use App\Services\AuditService;
use App\Services\Database;
use App\Services\ReceiptService;

class AppealController
{
    // Student: List My Appeals
    public function index(Request $request): void
    {
        $userId = Session::userId();
        $student = User::getStudentProfile($userId);

        $appeals = Database::query(
            "SELECT a.*, cr.request_number, o.name as office_name, ct.name as clearance_type_name, u.full_name as registrar_name 
             FROM appeals a 
             JOIN clearance_requests cr ON a.clearance_request_id = cr.id 
             JOIN offices o ON a.rejected_office_id = o.id 
             JOIN clearance_types ct ON cr.clearance_type_id = ct.id 
             LEFT JOIN users u ON a.registrar_user_id = u.id 
             WHERE a.student_id = :sid 
             ORDER BY a.created_at DESC",
            ['sid' => $student['id']]
        );

        Response::view('student.appeals', [
            'layout' => 'app',
            'pageTitle' => __('appeals'),
            'appeals' => $appeals,
        ]);
    }

    // Student: Show New Appeal Form
    public function showNew(Request $request, string $requestId): void
    {
        $userId = Session::userId();
        $student = User::getStudentProfile($userId);
        $crid = (int)$requestId;

        $req = Database::fetchOne(
            "SELECT cr.*, ct.name as clearance_type_name 
             FROM clearance_requests cr 
             JOIN clearance_types ct ON cr.clearance_type_id = ct.id 
             WHERE cr.id = :id AND cr.student_id = :sid AND cr.status = 'REJECTED' LIMIT 1",
            ['id' => $crid, 'sid' => $student['id']]
        );

        if (!$req) {
            Response::abort(404, "Rejected clearance request not found or not eligible for appeal.");
        }

        // Find the rejected office
        $rejectedApproval = Database::fetchOne(
            "SELECT ca.*, o.name as office_name, u.full_name as staff_name 
             FROM clearance_approvals ca 
             JOIN offices o ON ca.office_id = o.id 
             LEFT JOIN users u ON ca.acted_by_user_id = u.id 
             WHERE ca.clearance_request_id = :crid AND ca.status = 'REJECTED' LIMIT 1",
            ['crid' => $crid]
        );

        if (!$rejectedApproval) {
            Response::abort(400, "No rejected office stage found for this clearance request.");
        }

        Response::view('student.appeal_new', [
            'layout' => 'app',
            'pageTitle' => "Submit Appeal for Request #{$req['request_number']}",
            'req' => $req,
            'rejectedApproval' => $rejectedApproval,
        ]);
    }

    // Student: Submit Appeal
    public function submit(Request $request, string $requestId): void
    {
        $userId = Session::userId();
        $student = User::getStudentProfile($userId);
        $crid = (int)$requestId;

        $reason = trim((string)$request->input('reason'));
        $attachment = $request->file('evidence');

        if (empty($reason)) {
            Response::redirect("/student/appeals/new/{$crid}", 'error', 'Appeal justification statement is required.');
        }

        $req = Database::fetchOne(
            "SELECT * FROM clearance_requests WHERE id = :id AND student_id = :sid AND status = 'REJECTED' LIMIT 1",
            ['id' => $crid, 'sid' => $student['id']]
        );

        if (!$req) {
            Response::abort(404, "Invalid request for appeal.");
        }

        $rejectedApproval = Database::fetchOne(
            "SELECT office_id, sequence_number FROM clearance_approvals WHERE clearance_request_id = :crid AND status = 'REJECTED' LIMIT 1",
            ['crid' => $crid]
        );

        if (!$rejectedApproval) {
            Response::abort(400, "Cannot appeal a clearance that has no rejected office.");
        }

        $attachedPath = null;
        if ($attachment && !empty($attachment['tmp_name']) && $attachment['error'] === UPLOAD_ERR_OK) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $attachment['tmp_name']);
            finfo_close($finfo);

            $ext = pathinfo($attachment['name'], PATHINFO_EXTENSION);
            $storedName = 'appeal_' . bin2hex(random_bytes(12)) . '.' . $ext;
            $dest = STORAGE_PATH . '/receipts/' . $storedName;
            move_uploaded_file($attachment['tmp_name'], $dest);
            $attachedPath = $dest;
        }

        Database::transaction(function () use ($crid, $student, $rejectedApproval, $reason, $attachedPath, $req) {
            $now = date('Y-m-d H:i:s');

            // Insert appeal
            Database::execute(
                "INSERT INTO appeals (clearance_request_id, student_id, rejected_office_id, student_reason, supporting_attachment, status, created_at) 
                 VALUES (:crid, :sid, :oid, :rsn, :att, 'SUBMITTED', :now)",
                [
                    'crid' => $crid,
                    'sid' => $student['id'],
                    'oid' => $rejectedApproval['office_id'],
                    'rsn' => $reason,
                    'att' => $attachedPath,
                    'now' => $now,
                ]
            );

            $appealId = (int)Database::lastInsertId();

            // Update clearance status to APPEAL_PENDING
            Database::execute(
                "UPDATE clearance_requests SET status = 'APPEAL_PENDING', updated_at = :now WHERE id = :id",
                ['now' => $now, 'id' => $crid]
            );

            // History
            Database::execute(
                "INSERT INTO approval_history (clearance_request_id, office_id, sequence_number, action, notes, created_at) 
                 VALUES (:crid, :oid, :seq, 'APPEAL_SUBMITTED', :notes, :now)",
                [
                    'crid' => $crid,
                    'oid' => $rejectedApproval['office_id'],
                    'seq' => $rejectedApproval['sequence_number'],
                    'notes' => "Formal appeal submitted to Registrar. Statement: {$reason}",
                    'now' => $now,
                ]
            );

            AuditService::log('APPEAL_SUBMITTED', 'appeal', $appealId, "Submitted for Request #{$req['request_number']}");
        });

        Response::redirect("/student/appeals", 'success', __('appeal_submitted_success'));
    }

    // Registrar: List All Appeals
    public function registrarIndex(Request $request): void
    {
        $statusFilter = trim((string)$request->input('status', ''));

        $sql = "SELECT a.*, cr.request_number, cr.academic_year, cr.semester, 
                       s.student_id_code, u.full_name as student_full_name, d.name as department_name, 
                       o.name as rejected_office_name, o.sequence_number as office_seq, 
                       ca.rejection_reason as original_rejection_reason, ca.decision_at as rejected_at, 
                       reg.full_name as registrar_name 
                FROM appeals a 
                JOIN clearance_requests cr ON a.clearance_request_id = cr.id 
                JOIN students s ON a.student_id = s.id 
                JOIN users u ON s.user_id = u.id 
                JOIN departments d ON s.department_id = d.id 
                JOIN offices o ON a.rejected_office_id = o.id 
                JOIN clearance_approvals ca ON ca.clearance_request_id = cr.id AND ca.office_id = o.id 
                LEFT JOIN users reg ON a.registrar_user_id = reg.id 
                WHERE 1=1";
        $params = [];

        if (!empty($statusFilter)) {
            $sql .= " AND a.status = :st";
            $params['st'] = $statusFilter;
        }

        $sql .= " ORDER BY a.created_at DESC";
        $appeals = Database::query($sql, $params);

        Response::view('registrar.appeals', [
            'layout' => 'app',
            'pageTitle' => 'Student Appeals Management',
            'appeals' => $appeals,
            'statusFilter' => $statusFilter,
        ]);
    }

    // Registrar: Decide Appeal (Approve / Reject)
    public function decide(Request $request, string $id): void
    {
        $appealId = (int)$id;
        $action = (string)$request->input('action'); // 'approve' or 'reject'
        $decisionNotes = trim((string)$request->input('decision_notes'));
        $registrarId = Session::userId();

        if (empty($decisionNotes)) {
            Response::redirect('/registrar/appeals', 'error', 'A mandatory decision explanation is required.');
        }

        $appeal = Database::fetchOne(
            "SELECT a.*, cr.request_number, s.user_id as student_user_id, o.name as office_name, o.sequence_number 
             FROM appeals a 
             JOIN clearance_requests cr ON a.clearance_request_id = cr.id 
             JOIN students s ON a.student_id = s.id 
             JOIN offices o ON a.rejected_office_id = o.id 
             WHERE a.id = :id AND a.status IN ('SUBMITTED', 'UNDER_REVIEW') LIMIT 1",
            ['id' => $appealId]
        );

        if (!$appeal) {
            Response::redirect('/registrar/appeals', 'error', 'Appeal not found or already decided.');
        }

        $now = date('Y-m-d H:i:s');

        Database::transaction(function () use ($appeal, $appealId, $action, $decisionNotes, $registrarId, $now) {
            if ($action === 'approve') {
                // 1. Mark appeal APPROVED
                Database::execute(
                    "UPDATE appeals 
                     SET status = 'APPROVED', registrar_user_id = :rid, registrar_decision_notes = :notes, decided_at = :now, updated_at = :now 
                     WHERE id = :id",
                    [
                        'rid' => $registrarId,
                        'notes' => $decisionNotes,
                        'now' => $now,
                        'id' => $appealId,
                    ]
                );

                // 2. Controlled workflow reopening: Reopen rejected office to PENDING
                Database::execute(
                    "UPDATE clearance_approvals 
                     SET status = 'PENDING', rejection_reason = NULL, comments = CONCAT(IFNULL(comments, ''), '\n[Appeal Granted by Registrar: ', :notes, ']'), updated_at = :now 
                     WHERE clearance_request_id = :crid AND office_id = :oid",
                    [
                        'notes' => $decisionNotes,
                        'now' => $now,
                        'crid' => $appeal['clearance_request_id'],
                        'oid' => $appeal['rejected_office_id'],
                    ]
                );

                // 3. Update clearance request status to IN_PROGRESS (current_office_sequence stays at this office)
                Database::execute(
                    "UPDATE clearance_requests 
                     SET status = 'IN_PROGRESS', updated_at = :now 
                     WHERE id = :id",
                    ['now' => $now, 'id' => $appeal['clearance_request_id']]
                );

                // 4. Audit History
                Database::execute(
                    "INSERT INTO approval_history (clearance_request_id, office_id, sequence_number, action, acted_by_user_id, notes, created_at) 
                     VALUES (:crid, :oid, :seq, 'APPEAL_APPROVED', :rid, :notes, :now)",
                    [
                        'crid' => $appeal['clearance_request_id'],
                        'oid' => $appeal['rejected_office_id'],
                        'seq' => $appeal['sequence_number'],
                        'rid' => $registrarId,
                        'notes' => "Registrar approved appeal. Reopened Step {$appeal['sequence_number']}: {$appeal['office_name']}. Justification: {$decisionNotes}",
                        'now' => $now,
                    ]
                );

                // 5. Notify student
                Database::execute(
                    "INSERT INTO notifications (user_id, title, message, link, is_read, created_at) 
                     VALUES (:uid, :title, :msg, :link, 0, :now)",
                    [
                        'uid' => $appeal['student_user_id'],
                        'title' => '🎉 Appeal Approved by Registrar',
                        'msg' => "Your appeal for request #{$appeal['request_number']} has been approved. Step {$appeal['sequence_number']} ({$appeal['office_name']}) has been reopened for reconsideration.",
                        'link' => "/clearance/track/{$appeal['clearance_request_id']}",
                        'now' => $now,
                    ]
                );

                AuditService::log('APPEAL_APPROVED', 'appeal', $appealId, "Approved by Registrar ID {$registrarId}");
            } else {
                // Reject Appeal
                Database::execute(
                    "UPDATE appeals 
                     SET status = 'REJECTED', registrar_user_id = :rid, registrar_decision_notes = :notes, decided_at = :now, updated_at = :now 
                     WHERE id = :id",
                    [
                        'rid' => $registrarId,
                        'notes' => $decisionNotes,
                        'now' => $now,
                        'id' => $appealId,
                    ]
                );

                // Clearance request returns to REJECTED
                Database::execute(
                    "UPDATE clearance_requests 
                     SET status = 'REJECTED', updated_at = :now 
                     WHERE id = :id",
                    ['now' => $now, 'id' => $appeal['clearance_request_id']]
                );

                // Audit History
                Database::execute(
                    "INSERT INTO approval_history (clearance_request_id, office_id, sequence_number, action, acted_by_user_id, notes, created_at) 
                     VALUES (:crid, :oid, :seq, 'APPEAL_REJECTED', :rid, :notes, :now)",
                    [
                        'crid' => $appeal['clearance_request_id'],
                        'oid' => $appeal['rejected_office_id'],
                        'seq' => $appeal['sequence_number'],
                        'rid' => $registrarId,
                        'notes' => "Registrar rejected student appeal. Reason: {$decisionNotes}",
                        'now' => $now,
                    ]
                );

                // Notify student
                Database::execute(
                    "INSERT INTO notifications (user_id, title, message, link, is_read, created_at) 
                     VALUES (:uid, :title, :msg, :link, 0, :now)",
                    [
                        'uid' => $appeal['student_user_id'],
                        'title' => 'Appeal Decision: Rejected',
                        'msg' => "Your appeal for request #{$appeal['request_number']} was rejected by the Registrar. Reason: {$decisionNotes}",
                        'link' => "/student/appeals",
                        'now' => $now,
                    ]
                );

                AuditService::log('APPEAL_REJECTED', 'appeal', $appealId, "Rejected by Registrar ID {$registrarId}");
            }
        });

        Response::redirect('/registrar/appeals', 'success', 'Appeal decision recorded successfully.');
    }
}
