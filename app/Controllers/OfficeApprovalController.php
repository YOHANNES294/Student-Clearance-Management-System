<?php

namespace App\Controllers;

use App\Helpers\Request;
use App\Helpers\Response;
use App\Helpers\Session;
use App\Models\User;
use App\Services\ApprovalEngine;
use App\Services\Database;
use App\Services\Integrations\OfficeDataIntegrationService;

class OfficeApprovalController
{
    private function getStaffOfficeAssignment(int $userId): array
    {
        $assignment = User::getStaffOffice($userId);
        if (!$assignment) {
            Response::abort(403, "Access Denied: Your account is not assigned to any of the 15 Clearance Offices.");
        }
        return $assignment;
    }

    public function dashboard(Request $request): void
    {
        $userId = Session::userId();
        $office = $this->getStaffOfficeAssignment($userId);
        $officeId = (int)$office['office_id'];
        $sequence = (int)$office['sequence_number'];
        $deptId = $office['department_id'] ? (int)$office['department_id'] : null;

        // Pending actionable requests query
        $pendingSql = "SELECT COUNT(*) as c 
                       FROM clearance_requests cr 
                       JOIN clearance_approvals ca ON ca.clearance_request_id = cr.id AND ca.office_id = :oid 
                       JOIN students s ON cr.student_id = s.id 
                       WHERE ca.status = 'PENDING' AND cr.current_office_sequence = :seq";
        $params = ['oid' => $officeId, 'seq' => $sequence];

        if ($sequence === 10 && $deptId !== null) {
            $pendingSql .= " AND s.department_id = :did";
            $params['did'] = $deptId;
        }

        $pendingCount = (int)(Database::fetchOne($pendingSql, $params)['c'] ?? 0);

        // Approved by this office
        $approvedCount = (int)(Database::fetchOne(
            "SELECT COUNT(*) as c FROM clearance_approvals WHERE office_id = :oid AND status = 'APPROVED'",
            ['oid' => $officeId]
        )['c'] ?? 0);

        // Rejected by this office
        $rejectedCount = (int)(Database::fetchOne(
            "SELECT COUNT(*) as c FROM clearance_approvals WHERE office_id = :oid AND status = 'REJECTED'",
            ['oid' => $officeId]
        )['c'] ?? 0);

        // Top 5 actionable requests
        $reqSql = "SELECT cr.*, s.student_id_code, u.full_name as student_full_name, d.name as department_name, ct.name as clearance_type_name, ca.created_at as stage_created_at 
                   FROM clearance_requests cr 
                   JOIN clearance_approvals ca ON ca.clearance_request_id = cr.id AND ca.office_id = :oid 
                   JOIN students s ON cr.student_id = s.id 
                   JOIN users u ON s.user_id = u.id 
                   JOIN departments d ON s.department_id = d.id 
                   JOIN clearance_types ct ON cr.clearance_type_id = ct.id 
                   WHERE ca.status = 'PENDING' AND cr.current_office_sequence = :seq";
        if ($sequence === 10 && $deptId !== null) {
            $reqSql .= " AND s.department_id = :did";
        }
        $reqSql .= " ORDER BY cr.submitted_at ASC LIMIT 5";

        $actionable = Database::query($reqSql, $params);

        // Recent decisions by this office
        $recentDecisions = Database::query(
            "SELECT ca.*, cr.request_number, s.student_id_code, u.full_name as student_full_name 
             FROM clearance_approvals ca 
             JOIN clearance_requests cr ON ca.clearance_request_id = cr.id 
             JOIN students s ON cr.student_id = s.id 
             JOIN users u ON s.user_id = u.id 
             WHERE ca.office_id = :oid AND ca.status IN ('APPROVED', 'REJECTED') 
             ORDER BY ca.decision_at DESC LIMIT 5",
            ['oid' => $officeId]
        );

        Response::view('office.dashboard', [
            'layout' => 'app',
            'pageTitle' => "{$office['office_name']} Dashboard",
            'office' => $office,
            'pendingCount' => $pendingCount,
            'approvedCount' => $approvedCount,
            'rejectedCount' => $rejectedCount,
            'actionable' => $actionable,
            'recentDecisions' => $recentDecisions,
        ]);
    }

    public function actionableRequests(Request $request): void
    {
        $userId = Session::userId();
        $office = $this->getStaffOfficeAssignment($userId);
        $officeId = (int)$office['office_id'];
        $sequence = (int)$office['sequence_number'];
        $deptId = $office['department_id'] ? (int)$office['department_id'] : null;

        $search = trim((string)$request->input('search', ''));

        $sql = "SELECT cr.*, s.student_id_code, u.full_name as student_full_name, d.name as department_name, ct.name as clearance_type_name, ca.id as approval_id, ca.created_at as queued_at, pr.id as receipt_id 
                FROM clearance_requests cr 
                JOIN clearance_approvals ca ON ca.clearance_request_id = cr.id AND ca.office_id = :oid 
                JOIN students s ON cr.student_id = s.id 
                JOIN users u ON s.user_id = u.id 
                JOIN departments d ON s.department_id = d.id 
                JOIN clearance_types ct ON cr.clearance_type_id = ct.id 
                LEFT JOIN payment_receipts pr ON pr.clearance_request_id = cr.id 
                WHERE ca.status = 'PENDING' AND cr.current_office_sequence = :seq";
        $params = ['oid' => $officeId, 'seq' => $sequence];

        if ($sequence === 10 && $deptId !== null) {
            $sql .= " AND s.department_id = :did";
            $params['did'] = $deptId;
        }

        if (!empty($search)) {
            $sql .= " AND (cr.request_number LIKE :s1 OR s.student_id_code LIKE :s2 OR u.full_name LIKE :s3)";
            $params['s1'] = "%{$search}%";
            $params['s2'] = "%{$search}%";
            $params['s3'] = "%{$search}%";
        }

        $sql .= " ORDER BY cr.submitted_at ASC";
        $requests = Database::query($sql, $params);

        Response::view('office.requests', [
            'layout' => 'app',
            'pageTitle' => "Actionable Clearance Requests - {$office['office_name']}",
            'office' => $office,
            'requests' => $requests,
            'search' => $search,
        ]);
    }

    public function reviewRequest(Request $request, string $id): void
    {
        $userId = Session::userId();
        $office = $this->getStaffOfficeAssignment($userId);
        $requestId = (int)$id;

        $clearanceRequest = Database::fetchOne(
            "SELECT cr.*, s.student_id_code, s.program, s.year_of_study, s.admission_year, 
                    u.full_name as student_full_name, u.email as student_email, u.phone as student_phone, 
                    d.id as student_dept_id, d.name as department_name, d.code as department_code, 
                    ct.name as clearance_type_name, 
                    pr.id as receipt_id, pr.original_filename as receipt_filename, pr.file_size as receipt_size, pr.mime_type as receipt_mime 
             FROM clearance_requests cr 
             JOIN students s ON cr.student_id = s.id 
             JOIN users u ON s.user_id = u.id 
             JOIN departments d ON s.department_id = d.id 
             JOIN clearance_types ct ON cr.clearance_type_id = ct.id 
             LEFT JOIN payment_receipts pr ON pr.clearance_request_id = cr.id 
             WHERE cr.id = :id LIMIT 1",
            ['id' => $requestId]
        );

        if (!$clearanceRequest) {
            Response::abort(404, "Clearance request not found.");
        }

        // Office sequence verification
        $isMyTurn = ((int)$clearanceRequest['current_office_sequence'] === (int)$office['sequence_number'] &&
            in_array($clearanceRequest['status'], ['SUBMITTED', 'IN_PROGRESS', 'RESUBMISSION_REQUIRED'], true));

        // Enforce sequence 10 department check
        if ((int)$office['sequence_number'] === 10 && $office['department_id'] !== null) {
            if ((int)$office['department_id'] !== (int)$clearanceRequest['student_dept_id']) {
                Response::abort(403, "Access Denied: You are only authorized to review students of your assigned department.");
            }
        }

        // Fetch approval stage for this office
        $myApproval = Database::fetchOne(
            "SELECT * FROM clearance_approvals WHERE clearance_request_id = :crid AND office_id = :oid LIMIT 1",
            ['crid' => $requestId, 'oid' => $office['office_id']]
        );

        // Fetch all 15 stages
        $allStages = Database::query(
            "SELECT ca.*, o.name as office_name, o.code as office_code, u.full_name as staff_name 
             FROM clearance_approvals ca 
             JOIN offices o ON ca.office_id = o.id 
             LEFT JOIN users u ON ca.acted_by_user_id = u.id 
             WHERE ca.clearance_request_id = :crid 
             ORDER BY ca.sequence_number ASC",
            ['crid' => $requestId]
        );

        // Fetch history
        $history = Database::query(
            "SELECT ah.*, o.name as office_name, u.full_name as staff_name 
             FROM approval_history ah 
             LEFT JOIN offices o ON ah.office_id = o.id 
             LEFT JOIN users u ON ah.acted_by_user_id = u.id 
             WHERE ah.clearance_request_id = :crid 
             ORDER BY ah.created_at ASC",
            ['crid' => $requestId]
        );

        // Fetch authoritative institutional verification snapshot for this specific office
        $verificationData = null;
        try {
            $userContext = [
                'id' => $userId,
                'role' => Session::userRole(),
                'office_id' => (int)$office['office_id'],
                'department_id' => $office['department_id'] ? (int)$office['department_id'] : null,
                'office_sequence' => (int)$office['sequence_number'],
            ];
            $verificationData = OfficeDataIntegrationService::getVerificationForReview(
                $requestId,
                (int)$office['office_id'],
                $userContext
            );
        } catch (\Throwable $e) {
            error_log("Error retrieving verification for review: " . $e->getMessage());
        }

        Response::view('office.review', [
            'layout' => 'app',
            'pageTitle' => "Review Request #{$clearanceRequest['request_number']}",
            'req' => $clearanceRequest,
            'office' => $office,
            'myApproval' => $myApproval,
            'isMyTurn' => $isMyTurn,
            'allStages' => $allStages,
            'history' => $history,
            'verification' => $verificationData,
        ]);
    }

    public function refreshVerification(Request $request, string $id): void
    {
        $userId = Session::userId();
        $office = $this->getStaffOfficeAssignment($userId);
        $requestId = (int)$id;

        $userContext = [
            'id' => $userId,
            'role' => Session::userRole(),
            'office_id' => (int)$office['office_id'],
            'department_id' => $office['department_id'] ? (int)$office['department_id'] : null,
            'office_sequence' => (int)$office['sequence_number'],
        ];

        try {
            $result = OfficeDataIntegrationService::refreshVerification(
                $requestId,
                (int)$office['office_id'],
                $userContext
            );
            Session::flash('success', "Institutional records refreshed: " . ($result['snapshot']['summary_headline'] ?? 'Snapshot updated.'));
        } catch (\Throwable $e) {
            Session::flash('error', "Failed to refresh records: " . $e->getMessage());
        }

        Response::redirect("/office/requests/{$requestId}");
    }

    public function approve(Request $request, string $id): void
    {
        $userId = Session::userId();
        $requestId = (int)$id;
        $comments = trim((string)$request->input('comments', ''));

        try {
            $result = ApprovalEngine::approveStage($requestId, $userId, $comments ?: null);
            Response::redirect('/office/requests', 'success', $result['message']);
        } catch (\Throwable $e) {
            Response::redirect("/office/requests/{$requestId}", 'error', $e->getMessage());
        }
    }

    public function reject(Request $request, string $id): void
    {
        $userId = Session::userId();
        $requestId = (int)$id;
        $reason = (string)$request->input('rejection_reason');
        $comments = trim((string)$request->input('comments', ''));

        try {
            $result = ApprovalEngine::rejectStage($requestId, $userId, $reason, $comments ?: null);
            Response::redirect('/office/requests', 'warning', "Clearance request rejected. Student has been notified.");
        } catch (\Throwable $e) {
            Response::redirect("/office/requests/{$requestId}", 'error', $e->getMessage());
        }
    }

    public function history(Request $request): void
    {
        $userId = Session::userId();
        $office = $this->getStaffOfficeAssignment($userId);

        $decisions = Database::query(
            "SELECT ca.*, cr.request_number, cr.submitted_at, ct.name as clearance_type_name, 
                    s.student_id_code, u.full_name as student_full_name, staff.full_name as staff_name 
             FROM clearance_approvals ca 
             JOIN clearance_requests cr ON ca.clearance_request_id = cr.id 
             JOIN clearance_types ct ON cr.clearance_type_id = ct.id 
             JOIN students s ON cr.student_id = s.id 
             JOIN users u ON s.user_id = u.id 
             LEFT JOIN users staff ON ca.acted_by_user_id = staff.id 
             WHERE ca.office_id = :oid AND ca.status IN ('APPROVED', 'REJECTED') 
             ORDER BY ca.decision_at DESC",
            ['oid' => $office['office_id']]
        );

        Response::view('office.history', [
            'layout' => 'app',
            'pageTitle' => "Approval History - {$office['office_name']}",
            'office' => $office,
            'decisions' => $decisions,
        ]);
    }
}
