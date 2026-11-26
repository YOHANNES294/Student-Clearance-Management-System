<?php

namespace App\Controllers;

use App\Helpers\Request;
use App\Helpers\Response;
use App\Helpers\Session;
use App\Services\CertificateService;
use App\Services\Database;

class RegistrarController
{
    public function dashboard(Request $request): void
    {
        // Real database metrics
        $metrics = [
            'total_students' => (int)(Database::fetchOne("SELECT COUNT(*) as c FROM students")['c'] ?? 0),
            'total_requests' => (int)(Database::fetchOne("SELECT COUNT(*) as c FROM clearance_requests")['c'] ?? 0),
            'in_progress' => (int)(Database::fetchOne("SELECT COUNT(*) as c FROM clearance_requests WHERE status IN ('SUBMITTED', 'IN_PROGRESS', 'RESUBMISSION_REQUIRED')")['c'] ?? 0),
            'completed' => (int)(Database::fetchOne("SELECT COUNT(*) as c FROM clearance_requests WHERE status = 'COMPLETED'")['c'] ?? 0),
            'rejected' => (int)(Database::fetchOne("SELECT COUNT(*) as c FROM clearance_requests WHERE status = 'REJECTED'")['c'] ?? 0),
            'pending_appeals' => (int)(Database::fetchOne("SELECT COUNT(*) as c FROM appeals WHERE status IN ('SUBMITTED', 'UNDER_REVIEW')")['c'] ?? 0),
        ];

        // Clearance by type
        $byType = Database::query(
            "SELECT ct.name, COUNT(cr.id) as total 
             FROM clearance_types ct 
             LEFT JOIN clearance_requests cr ON cr.clearance_type_id = ct.id 
             GROUP BY ct.id, ct.name"
        );

        // Clearance by status
        $byStatus = Database::query(
            "SELECT status, COUNT(*) as total FROM clearance_requests GROUP BY status"
        );

        // Slowest Office calculation
        $officeLatency = Database::query(
            "SELECT o.name as office_name, o.sequence_number, 
                    COUNT(ca.id) as total_handled, 
                    AVG(TIMESTAMPDIFF(SECOND, ca.created_at, ca.decision_at)) as avg_seconds 
             FROM offices o 
             JOIN clearance_approvals ca ON ca.office_id = o.id 
             WHERE ca.status IN ('APPROVED', 'REJECTED') AND ca.decision_at IS NOT NULL 
             GROUP BY o.id, o.name, o.sequence_number 
             ORDER BY avg_seconds DESC LIMIT 1"
        );
        $slowestOffice = !empty($officeLatency[0]) ? $officeLatency[0] : null;

        // Recent requests
        $recentRequests = Database::query(
            "SELECT cr.*, s.student_id_code, u.full_name as student_full_name, ct.name as clearance_type_name, o.name as current_office_name 
             FROM clearance_requests cr 
             JOIN students s ON cr.student_id = s.id 
             JOIN users u ON s.user_id = u.id 
             JOIN clearance_types ct ON cr.clearance_type_id = ct.id 
             JOIN offices o ON cr.current_office_sequence = o.sequence_number 
             ORDER BY cr.submitted_at DESC LIMIT 8"
        );

        Response::view('registrar.dashboard', [
            'layout' => 'app',
            'pageTitle' => 'Registrar System Dashboard',
            'metrics' => $metrics,
            'byType' => $byType,
            'byStatus' => $byStatus,
            'slowestOffice' => $slowestOffice,
            'recentRequests' => $recentRequests,
        ]);
    }

    public function requests(Request $request): void
    {
        $search = trim((string)$request->input('search', ''));
        $statusFilter = trim((string)$request->input('status', ''));
        $typeFilter = (int)$request->input('type_id', 0);
        $deptFilter = (int)$request->input('dept_id', 0);

        $sql = "SELECT cr.*, s.student_id_code, u.full_name as student_full_name, d.name as department_name, 
                       ct.name as clearance_type_name, o.name as current_office_name 
                FROM clearance_requests cr 
                JOIN students s ON cr.student_id = s.id 
                JOIN users u ON s.user_id = u.id 
                JOIN departments d ON s.department_id = d.id 
                JOIN clearance_types ct ON cr.clearance_type_id = ct.id 
                JOIN offices o ON cr.current_office_sequence = o.sequence_number 
                WHERE 1=1";
        $params = [];

        if (!empty($search)) {
            $sql .= " AND (cr.request_number LIKE :s1 OR s.student_id_code LIKE :s2 OR u.full_name LIKE :s3)";
            $params['s1'] = "%{$search}%";
            $params['s2'] = "%{$search}%";
            $params['s3'] = "%{$search}%";
        }

        if (!empty($statusFilter)) {
            $sql .= " AND cr.status = :st";
            $params['st'] = $statusFilter;
        }

        if ($typeFilter > 0) {
            $sql .= " AND cr.clearance_type_id = :tid";
            $params['tid'] = $typeFilter;
        }

        if ($deptFilter > 0) {
            $sql .= " AND s.department_id = :did";
            $params['did'] = $deptFilter;
        }

        $sql .= " ORDER BY cr.submitted_at DESC";
        $requests = Database::query($sql, $params);

        $clearanceTypes = Database::query("SELECT * FROM clearance_types WHERE is_active = 1");
        $departments = Database::query("SELECT * FROM departments ORDER BY name ASC");

        Response::view('registrar.requests', [
            'layout' => 'app',
            'pageTitle' => __('clearance_requests'),
            'requests' => $requests,
            'clearanceTypes' => $clearanceTypes,
            'departments' => $departments,
            'search' => $search,
            'statusFilter' => $statusFilter,
            'typeFilter' => $typeFilter,
            'deptFilter' => $deptFilter,
        ]);
    }

    public function showRequest(Request $request, string $id): void
    {
        $requestId = (int)$id;

        $req = Database::fetchOne(
            "SELECT cr.*, s.student_id_code, s.program, s.year_of_study, s.admission_year, 
                    u.full_name as student_full_name, u.email as student_email, u.phone as student_phone, 
                    d.name as department_name, d.code as department_code, 
                    ct.name as clearance_type_name, 
                    pr.id as receipt_id, pr.original_filename as receipt_filename 
             FROM clearance_requests cr 
             JOIN students s ON cr.student_id = s.id 
             JOIN users u ON s.user_id = u.id 
             JOIN departments d ON s.department_id = d.id 
             JOIN clearance_types ct ON cr.clearance_type_id = ct.id 
             LEFT JOIN payment_receipts pr ON pr.clearance_request_id = cr.id 
             WHERE cr.id = :id LIMIT 1",
            ['id' => $requestId]
        );

        if (!$req) {
            Response::abort(404, "Clearance request not found.");
        }

        $approvals = Database::query(
            "SELECT ca.*, o.name as office_name, o.code as office_code, u.full_name as staff_name 
             FROM clearance_approvals ca 
             JOIN offices o ON ca.office_id = o.id 
             LEFT JOIN users u ON ca.acted_by_user_id = u.id 
             WHERE ca.clearance_request_id = :crid 
             ORDER BY ca.sequence_number ASC",
            ['crid' => $requestId]
        );

        $history = Database::query(
            "SELECT ah.*, o.name as office_name, u.full_name as staff_name 
             FROM approval_history ah 
             LEFT JOIN offices o ON ah.office_id = o.id 
             LEFT JOIN users u ON ah.acted_by_user_id = u.id 
             WHERE ah.clearance_request_id = :crid 
             ORDER BY ah.created_at ASC",
            ['crid' => $requestId]
        );

        $certificate = Database::fetchOne(
            "SELECT * FROM certificates WHERE clearance_request_id = :crid LIMIT 1",
            ['crid' => $requestId]
        );

        Response::view('registrar.show_request', [
            'layout' => 'app',
            'pageTitle' => "Clearance Request #{$req['request_number']}",
            'req' => $req,
            'approvals' => $approvals,
            'history' => $history,
            'certificate' => $certificate,
        ]);
    }

    public function certificates(Request $request): void
    {
        $search = trim((string)$request->input('search', ''));

        $sql = "SELECT c.*, cr.request_number, s.student_id_code, u.full_name as student_full_name, 
                       d.name as department_name, ct.name as clearance_type_name, rev.full_name as revoked_by_name 
                FROM certificates c 
                JOIN clearance_requests cr ON c.clearance_request_id = cr.id 
                JOIN students s ON c.student_id = s.id 
                JOIN users u ON s.user_id = u.id 
                JOIN departments d ON s.department_id = d.id 
                JOIN clearance_types ct ON cr.clearance_type_id = ct.id 
                LEFT JOIN users rev ON c.revoked_by_user_id = rev.id 
                WHERE 1=1";
        $params = [];

        if (!empty($search)) {
            $sql .= " AND (c.certificate_number LIKE :s1 OR s.student_id_code LIKE :s2 OR u.full_name LIKE :s3)";
            $params['s1'] = "%{$search}%";
            $params['s2'] = "%{$search}%";
            $params['s3'] = "%{$search}%";
        }

        $sql .= " ORDER BY c.issued_at DESC";
        $certificates = Database::query($sql, $params);

        Response::view('registrar.certificates', [
            'layout' => 'app',
            'pageTitle' => 'Certificates Registry',
            'certificates' => $certificates,
            'search' => $search,
        ]);
    }

    public function revokeCertificate(Request $request, string $id): void
    {
        $certId = (int)$id;
        $reason = trim((string)$request->input('revocation_reason'));
        $adminId = Session::userId();

        if (empty($reason)) {
            Response::redirect('/registrar/certificates', 'error', 'A revocation reason is required.');
        }

        try {
            CertificateService::revoke($certId, $reason, $adminId);
            Response::redirect('/registrar/certificates', 'success', 'Certificate revoked successfully.');
        } catch (\Throwable $e) {
            Response::redirect('/registrar/certificates', 'error', $e->getMessage());
        }
    }

    public function reports(Request $request): void
    {
        $startDate = (string)$request->input('start_date', date('Y-01-01'));
        $endDate = (string)$request->input('end_date', date('Y-m-d'));

        // 1. Overall stats
        $totalSubmitted = (int)(Database::fetchOne(
            "SELECT COUNT(*) as c FROM clearance_requests WHERE DATE(submitted_at) BETWEEN :s AND :e",
            ['s' => $startDate, 'e' => $endDate]
        )['c'] ?? 0);

        $totalCompleted = (int)(Database::fetchOne(
            "SELECT COUNT(*) as c FROM clearance_requests WHERE status = 'COMPLETED' AND DATE(completed_at) BETWEEN :s AND :e",
            ['s' => $startDate, 'e' => $endDate]
        )['c'] ?? 0);

        $totalRejected = (int)(Database::fetchOne(
            "SELECT COUNT(*) as c FROM clearance_requests WHERE status = 'REJECTED' AND DATE(submitted_at) BETWEEN :s AND :e",
            ['s' => $startDate, 'e' => $endDate]
        )['c'] ?? 0);

        // 2. Average overall clearance duration in hours
        $avgDurationRow = Database::fetchOne(
            "SELECT AVG(TIMESTAMPDIFF(HOUR, submitted_at, completed_at)) as avg_hours 
             FROM clearance_requests 
             WHERE status = 'COMPLETED' AND completed_at IS NOT NULL AND DATE(submitted_at) BETWEEN :s AND :e",
            ['s' => $startDate, 'e' => $endDate]
        );
        $avgClearanceHours = round((float)($avgDurationRow['avg_hours'] ?? 0), 1);

        // 3. Per-office latency & Slowest Office
        $officePerformance = Database::query(
            "SELECT o.name as office_name, o.sequence_number, 
                    COUNT(ca.id) as processed_count, 
                    SUM(CASE WHEN ca.status = 'APPROVED' THEN 1 ELSE 0 END) as approved_count, 
                    SUM(CASE WHEN ca.status = 'REJECTED' THEN 1 ELSE 0 END) as rejected_count, 
                    ROUND(AVG(TIMESTAMPDIFF(MINUTE, ca.created_at, ca.decision_at)), 1) as avg_minutes 
             FROM offices o 
             LEFT JOIN clearance_approvals ca ON ca.office_id = o.id AND ca.status IN ('APPROVED', 'REJECTED') AND ca.decision_at IS NOT NULL 
             GROUP BY o.id, o.name, o.sequence_number 
             ORDER BY o.sequence_number ASC"
        );

        // Slowest office by latency
        $sortedByLatency = $officePerformance;
        usort($sortedByLatency, fn($a, $b) => ($b['avg_minutes'] ?? 0) <=> ($a['avg_minutes'] ?? 0));
        $slowest = !empty($sortedByLatency[0]) && ($sortedByLatency[0]['avg_minutes'] > 0) ? $sortedByLatency[0] : null;

        // 4. By Clearance Type
        $byType = Database::query(
            "SELECT ct.name, COUNT(cr.id) as total 
             FROM clearance_types ct 
             LEFT JOIN clearance_requests cr ON cr.clearance_type_id = ct.id AND DATE(cr.submitted_at) BETWEEN :s AND :e 
             GROUP BY ct.id, ct.name",
            ['s' => $startDate, 'e' => $endDate]
        );

        // 5. By Department
        $byDept = Database::query(
            "SELECT d.name as department_name, COUNT(cr.id) as total 
             FROM departments d 
             LEFT JOIN students s ON s.department_id = d.id 
             LEFT JOIN clearance_requests cr ON cr.student_id = s.id AND DATE(cr.submitted_at) BETWEEN :s AND :e 
             GROUP BY d.id, d.name",
            ['s' => $startDate, 'e' => $endDate]
        );

        Response::view('registrar.reports', [
            'layout' => 'app',
            'pageTitle' => __('reports'),
            'startDate' => $startDate,
            'endDate' => $endDate,
            'totalSubmitted' => $totalSubmitted,
            'totalCompleted' => $totalCompleted,
            'totalRejected' => $totalRejected,
            'avgClearanceHours' => $avgClearanceHours,
            'officePerformance' => $officePerformance,
            'slowest' => $slowest,
            'byType' => $byType,
            'byDept' => $byDept,
        ]);
    }

    public function exportCsv(Request $request): void
    {
        $startDate = (string)$request->input('start_date', date('Y-01-01'));
        $endDate = (string)$request->input('end_date', date('Y-m-d'));

        $requests = Database::query(
            "SELECT cr.request_number, s.student_id_code, u.full_name, d.name as department, ct.name as clearance_type, 
                    cr.academic_year, cr.semester, cr.current_office_sequence, cr.status, cr.submitted_at, cr.completed_at 
             FROM clearance_requests cr 
             JOIN students s ON cr.student_id = s.id 
             JOIN users u ON s.user_id = u.id 
             JOIN departments d ON s.department_id = d.id 
             JOIN clearance_types ct ON cr.clearance_type_id = ct.id 
             WHERE DATE(cr.submitted_at) BETWEEN :s AND :e 
             ORDER BY cr.submitted_at DESC",
            ['s' => $startDate, 'e' => $endDate]
        );

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=global_college_clearance_report_' . date('Ymd_His') . '.csv');

        $out = fopen('php://output', 'w');
        fputcsv($out, [
            'Request Number', 'Student ID', 'Student Full Name', 'Department',
            'Clearance Type', 'Academic Year', 'Semester', 'Current Stage',
            'Status', 'Submitted At', 'Completed At'
        ]);

        foreach ($requests as $r) {
            fputcsv($out, [
                $r['request_number'], $r['student_id_code'], $r['full_name'], $r['department'],
                $r['clearance_type'], $r['academic_year'], $r['semester'], $r['current_office_sequence'],
                $r['status'], $r['submitted_at'], $r['completed_at'] ?? '—'
            ]);
        }

        fclose($out);
        exit;
    }
}
