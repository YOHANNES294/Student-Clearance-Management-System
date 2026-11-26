<?php

namespace App\Controllers;

use App\Helpers\Request;
use App\Helpers\Response;
use App\Helpers\Session;
use App\Services\AuditService;
use App\Services\AuthService;
use App\Services\Database;

class AdminController
{
    public function dashboard(Request $request): void
    {
        $metrics = [
            'total_users' => (int)(Database::fetchOne("SELECT COUNT(*) as c FROM users")['c'] ?? 0),
            'total_students' => (int)(Database::fetchOne("SELECT COUNT(*) as c FROM students")['c'] ?? 0),
            'total_staff' => (int)(Database::fetchOne("SELECT COUNT(*) as c FROM users WHERE role = 'office_staff'")['c'] ?? 0),
            'total_requests' => (int)(Database::fetchOne("SELECT COUNT(*) as c FROM clearance_requests")['c'] ?? 0),
            'pending_resets' => (int)(Database::fetchOne("SELECT COUNT(*) as c FROM password_reset_requests WHERE status = 'PENDING'")['c'] ?? 0),
        ];

        $recentLogs = Database::query(
            "SELECT al.*, u.username, u.full_name FROM activity_logs al LEFT JOIN users u ON al.user_id = u.id ORDER BY al.created_at DESC LIMIT 10"
        );

        $offices = Database::query("SELECT * FROM offices ORDER BY sequence_number ASC");

        Response::view('admin.dashboard', [
            'layout' => 'app',
            'pageTitle' => 'Administrator Console',
            'metrics' => $metrics,
            'recentLogs' => $recentLogs,
            'offices' => $offices,
        ]);
    }

    public function users(Request $request): void
    {
        $search = trim((string)$request->input('search', ''));
        $roleFilter = trim((string)$request->input('role', ''));

        $sql = "SELECT u.*, s.student_id_code, d.name as department_name, o.name as assigned_office 
                FROM users u 
                LEFT JOIN students s ON s.user_id = u.id 
                LEFT JOIN departments d ON s.department_id = d.id 
                LEFT JOIN staff_offices so ON so.user_id = u.id 
                LEFT JOIN offices o ON so.office_id = o.id 
                WHERE 1=1";
        $params = [];

        if (!empty($search)) {
            $sql .= " AND (u.username LIKE :s1 OR u.full_name LIKE :s2 OR u.email LIKE :s3 OR s.student_id_code LIKE :s4)";
            $params['s1'] = "%{$search}%";
            $params['s2'] = "%{$search}%";
            $params['s3'] = "%{$search}%";
            $params['s4'] = "%{$search}%";
        }

        if (!empty($roleFilter)) {
            $sql .= " AND u.role = :r";
            $params['r'] = $roleFilter;
        }

        $sql .= " ORDER BY u.id DESC LIMIT 100";
        $users = Database::query($sql, $params);
        $departments = Database::query("SELECT * FROM departments ORDER BY name ASC");
        $offices = Database::query("SELECT * FROM offices ORDER BY sequence_number ASC");

        Response::view('admin.users', [
            'layout' => 'app',
            'pageTitle' => 'User Management',
            'users' => $users,
            'departments' => $departments,
            'offices' => $offices,
            'search' => $search,
            'roleFilter' => $roleFilter,
        ]);
    }

    public function createUser(Request $request): void
    {
        $username = trim((string)$request->input('username'));
        $fullName = trim((string)$request->input('full_name'));
        $email = trim((string)$request->input('email'));
        $phone = trim((string)$request->input('phone'));
        $role = trim((string)$request->input('role'));
        $password = (string)$request->input('password');
        $officeId = (int)$request->input('office_id');
        $departmentId = (int)$request->input('department_id');

        if (empty($username) || empty($fullName) || empty($role) || empty($password)) {
            Response::redirect('/admin/users', 'error', 'Username, Full Name, Role, and Password are required.');
        }

        // Check duplicate username
        $existing = Database::fetchOne("SELECT id FROM users WHERE username = :u LIMIT 1", ['u' => $username]);
        if ($existing) {
            Response::redirect('/admin/users', 'error', "Username '{$username}' is already in use.");
        }

        Database::transaction(function () use ($username, $fullName, $email, $phone, $role, $password, $officeId, $departmentId) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            Database::execute(
                "INSERT INTO users (username, password_hash, full_name, email, phone, role, is_active, must_change_password, created_at) 
                 VALUES (:u, :p, :fn, :em, :ph, :ro, 1, 0, :cat)",
                [
                    'u' => $username,
                    'p' => $hash,
                    'fn' => $fullName,
                    'em' => $email ?: null,
                    'ph' => $phone ?: null,
                    'ro' => $role,
                    'cat' => date('Y-m-d H:i:s'),
                ]
            );

            $newUserId = (int)Database::lastInsertId();

            if ($role === 'office_staff' && $officeId > 0) {
                Database::execute(
                    "INSERT INTO staff_offices (user_id, office_id, department_id, assigned_at) VALUES (:uid, :oid, :did, :at)",
                    [
                        'uid' => $newUserId,
                        'oid' => $officeId,
                        'did' => $departmentId > 0 ? $departmentId : null,
                        'at' => date('Y-m-d H:i:s'),
                    ]
                );
            }

            AuditService::log('USER_CREATED', 'user', $newUserId, "Created account for {$username} ({$role})");
        });

        Response::redirect('/admin/users', 'success', "User '{$username}' created successfully.");
    }

    public function toggleUserStatus(Request $request, string $id): void
    {
        $userId = (int)$id;
        $user = Database::fetchOne("SELECT id, is_active, username FROM users WHERE id = :id LIMIT 1", ['id' => $userId]);

        if (!$user) {
            Response::redirect('/admin/users', 'error', 'User not found.');
        }

        $newStatus = $user['is_active'] ? 0 : 1;
        Database::execute("UPDATE users SET is_active = :st WHERE id = :id", ['st' => $newStatus, 'id' => $userId]);

        AuditService::log('USER_STATUS_TOGGLED', 'user', $userId, "Status set to {$newStatus}");
        Response::redirect('/admin/users', 'success', "Status for {$user['username']} updated.");
    }

    public function offices(Request $request): void
    {
        $offices = Database::query(
            "SELECT o.*, u.full_name as assigned_staff, u.username as staff_username, d.name as dept_name 
             FROM offices o 
             LEFT JOIN staff_offices so ON so.office_id = o.id 
             LEFT JOIN users u ON so.user_id = u.id 
             LEFT JOIN departments d ON so.department_id = d.id 
             ORDER BY o.sequence_number ASC"
        );

        $staffUsers = Database::query("SELECT id, full_name, username FROM users WHERE role = 'office_staff' AND is_active = 1 ORDER BY full_name ASC");
        $departments = Database::query("SELECT * FROM departments ORDER BY name ASC");

        Response::view('admin.offices', [
            'layout' => 'app',
            'pageTitle' => '15 Offices & Staff Assignment',
            'offices' => $offices,
            'staffUsers' => $staffUsers,
            'departments' => $departments,
        ]);
    }

    public function assignOffice(Request $request): void
    {
        $officeId = (int)$request->input('office_id');
        $userId = (int)$request->input('user_id');
        $departmentId = (int)$request->input('department_id');

        if ($officeId <= 0 || $userId <= 0) {
            Response::redirect('/admin/offices', 'error', 'Both office and staff user selection are required.');
        }

        // Remove prior assignment for this office or replace
        Database::transaction(function () use ($officeId, $userId, $departmentId) {
            Database::execute("DELETE FROM staff_offices WHERE office_id = :oid", ['oid' => $officeId]);
            Database::execute(
                "INSERT INTO staff_offices (user_id, office_id, department_id, assigned_at) VALUES (:uid, :oid, :did, :at)",
                [
                    'uid' => $userId,
                    'oid' => $officeId,
                    'did' => $departmentId > 0 ? $departmentId : null,
                    'at' => date('Y-m-d H:i:s'),
                ]
            );
            AuditService::log('OFFICE_STAFF_ASSIGNED', 'office', $officeId, "Assigned user ID {$userId}");
        });

        Response::redirect('/admin/offices', 'success', 'Office staff assignment updated successfully.');
    }

    public function passwordResets(Request $request): void
    {
        $resets = Database::query(
            "SELECT prr.*, u.username, u.full_name, u.role, u.email 
             FROM password_reset_requests prr 
             JOIN users u ON prr.user_id = u.id 
             ORDER BY prr.created_at DESC"
        );

        Response::view('admin.password_resets', [
            'layout' => 'app',
            'pageTitle' => 'Password Reset Requests',
            'resets' => $resets,
        ]);
    }

    public function decidePasswordReset(Request $request, string $id): void
    {
        $requestId = (int)$id;
        $action = (string)$request->input('action');
        $notes = trim((string)$request->input('admin_notes', ''));
        $adminId = Session::userId();

        $approve = ($action === 'approve');
        $result = AuthService::processPasswordReset($requestId, $approve, $notes, $adminId);

        if ($result['success']) {
            Response::redirect('/admin/password-resets', 'success', $result['message']);
        } else {
            Response::redirect('/admin/password-resets', 'error', $result['message']);
        }
    }

    public function auditLogs(Request $request): void
    {
        $logs = Database::query(
            "SELECT al.*, u.username, u.full_name 
             FROM activity_logs al 
             LEFT JOIN users u ON al.user_id = u.id 
             ORDER BY al.created_at DESC LIMIT 150"
        );

        Response::view('admin.audit_logs', [
            'layout' => 'app',
            'pageTitle' => 'System Audit & Activity Logs',
            'logs' => $logs,
        ]);
    }

    public function settings(Request $request): void
    {
        $settings = Database::query("SELECT * FROM system_settings ORDER BY setting_key ASC");

        Response::view('admin.settings', [
            'layout' => 'app',
            'pageTitle' => 'System Settings',
            'settings' => $settings,
        ]);
    }

    public function updateSettings(Request $request): void
    {
        $inputs = $request->input();
        foreach ($inputs as $key => $val) {
            if ($key === '_csrf_token' || $key === '_method') {
                continue;
            }
            Database::execute(
                "UPDATE system_settings SET setting_value = :val, updated_at = :uat WHERE setting_key = :k",
                ['val' => (string)$val, 'uat' => date('Y-m-d H:i:s'), 'k' => $key]
            );
        }

        AuditService::log('SETTINGS_UPDATED', 'system_settings', null, "System settings adjusted");
        Response::redirect('/admin/settings', 'success', 'System settings updated successfully.');
    }
}
