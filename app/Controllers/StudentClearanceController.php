<?php

namespace App\Controllers;

use App\Helpers\QrCode;
use App\Helpers\Request;
use App\Helpers\Response;
use App\Helpers\Session;
use App\Models\User;
use App\Services\ApprovalEngine;
use App\Services\Database;
use App\Services\ReceiptService;

class StudentClearanceController
{
    public function dashboard(Request $request): void
    {
        $userId = Session::userId();
        $student = User::getStudentProfile($userId);

        if (!$student) {
            Response::abort(403, "Student profile record not found for authenticated user.");
        }

        $studentId = (int)$student['id'];

        // Compute metrics from actual database
        $metrics = [
            'total_requests' => (int)(Database::fetchOne("SELECT COUNT(*) as c FROM clearance_requests WHERE student_id = :sid", ['sid' => $studentId])['c'] ?? 0),
            'active_requests' => (int)(Database::fetchOne("SELECT COUNT(*) as c FROM clearance_requests WHERE student_id = :sid AND status NOT IN ('COMPLETED', 'CANCELLED')", ['sid' => $studentId])['c'] ?? 0),
            'completed_requests' => (int)(Database::fetchOne("SELECT COUNT(*) as c FROM clearance_requests WHERE student_id = :sid AND status = 'COMPLETED'", ['sid' => $studentId])['c'] ?? 0),
            'rejected_requests' => (int)(Database::fetchOne("SELECT COUNT(*) as c FROM clearance_requests WHERE student_id = :sid AND status = 'REJECTED'", ['sid' => $studentId])['c'] ?? 0),
        ];

        // Active request with current office name
        $activeRequest = Database::fetchOne(
            "SELECT cr.*, ct.name as clearance_type_name, o.name as current_office_name, o.sequence_number as office_seq 
             FROM clearance_requests cr 
             JOIN clearance_types ct ON cr.clearance_type_id = ct.id 
             JOIN offices o ON cr.current_office_sequence = o.sequence_number 
             WHERE cr.student_id = :sid AND cr.status NOT IN ('COMPLETED', 'CANCELLED') 
             ORDER BY cr.id DESC LIMIT 1",
            ['sid' => $studentId]
        );

        // Fetch recent requests
        $requests = Database::query(
            "SELECT cr.*, ct.name as clearance_type_name 
             FROM clearance_requests cr 
             JOIN clearance_types ct ON cr.clearance_type_id = ct.id 
             WHERE cr.student_id = :sid 
             ORDER BY cr.id DESC LIMIT 5",
            ['sid' => $studentId]
        );

        // Available Certificates
        $certificates = Database::query(
            "SELECT c.*, cr.request_number, ct.name as clearance_type_name 
             FROM certificates c 
             JOIN clearance_requests cr ON c.clearance_request_id = cr.id 
             JOIN clearance_types ct ON cr.clearance_type_id = ct.id 
             WHERE c.student_id = :sid AND c.is_revoked = 0 
             ORDER BY c.issued_at DESC",
            ['sid' => $studentId]
        );

        Response::view('student.dashboard', [
            'layout' => 'app',
            'pageTitle' => __('dashboard'),
            'student' => $student,
            'metrics' => $metrics,
            'activeRequest' => $activeRequest,
            'requests' => $requests,
            'certificates' => $certificates,
        ]);
    }

    public function showNewRequest(Request $request): void
    {
        $userId = Session::userId();
        $student = User::getStudentProfile($userId);

        if (!$student) {
            Response::abort(403, "Student profile record not found.");
        }

        // Check if an active request is already open
        $active = Database::fetchOne(
            "SELECT id, request_number FROM clearance_requests WHERE student_id = :sid AND status NOT IN ('COMPLETED', 'CANCELLED') LIMIT 1",
            ['sid' => $student['id']]
        );

        if ($active) {
            Response::redirect("/clearance/track/{$active['id']}", 'warning', __('active_request_exists'));
        }

        $clearanceTypes = Database::query("SELECT * FROM clearance_types WHERE is_active = 1 ORDER BY id ASC");
        $settings = Database::query("SELECT setting_key, setting_value FROM system_settings");
        $settingsMap = array_column($settings, 'setting_value', 'setting_key');

        Response::view('student.new_request', [
            'layout' => 'app',
            'pageTitle' => __('new_request'),
            'student' => $student,
            'clearanceTypes' => $clearanceTypes,
            'currentAcademicYear' => $settingsMap['current_academic_year'] ?? '2026/2027',
            'currentSemester' => $settingsMap['current_semester'] ?? 'Semester II',
        ]);
    }

    public function submitRequest(Request $request): void
    {
        $userId = Session::userId();
        $student = User::getStudentProfile($userId);

        if (!$student) {
            Response::abort(403, "Student profile not found.");
        }

        $clearanceTypeId = (int)$request->input('clearance_type_id');
        $academicYear = (string)$request->input('academic_year');
        $semester = (string)$request->input('semester');
        $reason = (string)$request->input('reason');
        $declaration = (bool)$request->input('declaration');
        $receiptFile = $request->file('receipt');

        if (!$declaration) {
            Response::redirect('/clearance/new', 'error', 'You must accept the institutional declaration.');
        }

        if ($clearanceTypeId <= 0 || empty($reason) || !$receiptFile) {
            Response::redirect('/clearance/new', 'error', 'Please fill all required fields and attach your payment receipt.');
        }

        try {
            $created = ApprovalEngine::createClearanceRequest(
                (int)$student['id'],
                $clearanceTypeId,
                $reason,
                $academicYear,
                $semester,
                $receiptFile
            );

            Response::redirect("/clearance/track/{$created['id']}", 'success', __('request_submitted_success'));
        } catch (\Throwable $e) {
            Response::redirect('/clearance/new', 'error', $e->getMessage());
        }
    }

    public function track(Request $request, ?string $id = null): void
    {
        $userId = Session::userId();
        $student = User::getStudentProfile($userId);

        if (!$student) {
            Response::abort(403, "Student record not found.");
        }

        $studentId = (int)$student['id'];

        // If no ID is passed, pick active or most recent request
        if (!$id) {
            $latest = Database::fetchOne(
                "SELECT id FROM clearance_requests WHERE student_id = :sid ORDER BY id DESC LIMIT 1",
                ['sid' => $studentId]
            );
            if ($latest) {
                Response::redirect("/clearance/track/{$latest['id']}");
            } else {
                Response::redirect('/clearance/new', 'info', 'You do not have any clearance requests yet. Start your first request below.');
            }
        }

        $requestId = (int)$id;

        $clearanceRequest = Database::fetchOne(
            "SELECT cr.*, ct.name as clearance_type_name, ct.code as clearance_type_code, pr.id as receipt_id, pr.original_filename as receipt_filename 
             FROM clearance_requests cr 
             JOIN clearance_types ct ON cr.clearance_type_id = ct.id 
             LEFT JOIN payment_receipts pr ON pr.clearance_request_id = cr.id 
             WHERE cr.id = :id AND cr.student_id = :sid LIMIT 1",
            ['id' => $requestId, 'sid' => $studentId]
        );

        if (!$clearanceRequest) {
            Response::abort(404, "Clearance request not found.");
        }

        // Fetch all 15 approval stages with office details and staff names
        $approvals = Database::query(
            "SELECT ca.*, o.name as office_name, o.code as office_code, o.description as office_desc, u.full_name as staff_name 
             FROM clearance_approvals ca 
             JOIN offices o ON ca.office_id = o.id 
             LEFT JOIN users u ON ca.acted_by_user_id = u.id 
             WHERE ca.clearance_request_id = :crid 
             ORDER BY ca.sequence_number ASC",
            ['crid' => $requestId]
        );

        // Fetch approval history
        $history = Database::query(
            "SELECT ah.*, o.name as office_name, u.full_name as staff_name 
             FROM approval_history ah 
             LEFT JOIN offices o ON ah.office_id = o.id 
             LEFT JOIN users u ON ah.acted_by_user_id = u.id 
             WHERE ah.clearance_request_id = :crid 
             ORDER BY ah.created_at ASC",
            ['crid' => $requestId]
        );

        // Check if certificate exists
        $certificate = Database::fetchOne(
            "SELECT * FROM certificates WHERE clearance_request_id = :crid LIMIT 1",
            ['crid' => $requestId]
        );

        Response::view('student.track', [
            'layout' => 'app',
            'pageTitle' => __('track_clearance') . " (#{$clearanceRequest['request_number']})",
            'req' => $clearanceRequest,
            'approvals' => $approvals,
            'history' => $history,
            'certificate' => $certificate,
        ]);
    }

    public function resubmit(Request $request, string $id): void
    {
        $userId = Session::userId();
        $student = User::getStudentProfile($userId);
        $requestId = (int)$id;

        $explanation = (string)$request->input('explanation');
        $newReceipt = $request->file('new_receipt');

        try {
            ApprovalEngine::resubmit($requestId, (int)$student['id'], $explanation, $newReceipt);
            Response::redirect("/clearance/track/{$requestId}", 'success', 'Your clearance request has been resubmitted for review.');
        } catch (\Throwable $e) {
            Response::redirect("/clearance/track/{$requestId}", 'error', $e->getMessage());
        }
    }

    public function certificates(Request $request): void
    {
        $userId = Session::userId();
        $student = User::getStudentProfile($userId);

        $certificates = Database::query(
            "SELECT c.*, cr.request_number, ct.name as clearance_type_name 
             FROM certificates c 
             JOIN clearance_requests cr ON c.clearance_request_id = cr.id 
             JOIN clearance_types ct ON cr.clearance_type_id = ct.id 
             WHERE c.student_id = :sid 
             ORDER BY c.issued_at DESC",
            ['sid' => $student['id']]
        );

        Response::view('student.certificates', [
            'layout' => 'app',
            'pageTitle' => __('my_certificates'),
            'certificates' => $certificates,
        ]);
    }

    public function viewCertificate(Request $request, string $id): void
    {
        $userId = Session::userId();
        $requestId = (int)$id;
        $user = Session::user();

        $cert = Database::fetchOne(
            "SELECT c.*, cr.request_number, cr.completed_at, cr.academic_year, cr.semester, 
                    ct.name as clearance_type_name, 
                    s.student_id_code, s.program, s.year_of_study, 
                    u.full_name as student_full_name, 
                    d.name as department_name, d.code as department_code 
             FROM certificates c 
             JOIN clearance_requests cr ON c.clearance_request_id = cr.id 
             JOIN clearance_types ct ON cr.clearance_type_id = ct.id 
             JOIN students s ON c.student_id = s.id 
             JOIN users u ON s.user_id = u.id 
             JOIN departments d ON s.department_id = d.id 
             WHERE cr.id = :crid LIMIT 1",
            ['crid' => $requestId]
        );

        if (!$cert) {
            Response::abort(404, "Certificate not found or clearance not yet completed.");
        }

        // Authorization check: student owner or registrar/admin
        if ($user['role'] === 'student') {
            $studentProfile = User::getStudentProfile($userId);
            if ((int)$cert['student_id'] !== (int)$studentProfile['id']) {
                Response::abort(403, "Access denied: You can only view your own certificate.");
            }
        }

        $appUrl = (require CONFIG_PATH . '/app.php')['url'] ?? 'http://localhost:8000';
        $verifyUrl = $appUrl . '/verify/' . $cert['verification_token'];
        $qrSvg = QrCode::svg($verifyUrl, 160);

        Response::view('certificates.show', [
            'layout' => 'app',
            'pageTitle' => 'Clearance Certificate - ' . $cert['certificate_number'],
            'cert' => $cert,
            'qrSvg' => $qrSvg,
            'verifyUrl' => $verifyUrl,
        ]);
    }

    public function viewReceipt(Request $request, string $id): void
    {
        $receiptId = (int)$id;
        $receipt = Database::fetchOne("SELECT * FROM payment_receipts WHERE id = :id LIMIT 1", ['id' => $receiptId]);

        if (!$receipt) {
            Response::abort(404, "Receipt not found.");
        }

        $user = Session::user();
        if (!ReceiptService::canAccess($receipt, $user)) {
            Response::abort(403, "Access Denied: You do not have permission to view this receipt.");
        }

        Response::streamFile($receipt['file_path'], $receipt['mime_type'], false, $receipt['original_filename']);
    }
}
