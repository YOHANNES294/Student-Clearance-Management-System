<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Request;
use App\Helpers\Response;
use App\Helpers\Session;
use App\Services\AuditService;
use App\Services\Database;
use App\Services\Integrations\HrEmployeeSyncService;
use Throwable;

class EmployeeManagementController
{
    /**
     * Display HR Employee directory and synchronization console.
     */
    public function index(Request $request): void
    {
        $search = trim((string)$request->input('search', ''));
        $deptFilter = trim((string)$request->input('department', ''));
        $statusFilter = trim((string)$request->input('status', ''));
        $transferOnly = (int)$request->input('transfers', 0);

        $sql = "SELECT he.*, o.name as suggested_office_name, o.sequence_number as office_sequence,
                       u.id as linked_user_id, u.username as linked_username, u.role as linked_role, u.is_active as user_active
                FROM hr_employees he
                LEFT JOIN offices o ON he.suggested_office_id = o.id
                LEFT JOIN users u ON he.user_id = u.id OR he.hr_employee_id = u.hr_employee_id
                WHERE 1=1";
        $params = [];

        if (!empty($search)) {
            $sql .= " AND (he.hr_employee_id LIKE :s1 OR he.full_name LIKE :s2 OR he.email LIKE :s3 OR he.position LIKE :s4)";
            $params['s1'] = "%{$search}%";
            $params['s2'] = "%{$search}%";
            $params['s3'] = "%{$search}%";
            $params['s4'] = "%{$search}%";
        }

        if (!empty($deptFilter)) {
            $sql .= " AND he.department = :dept";
            $params['dept'] = $deptFilter;
        }

        if (!empty($statusFilter)) {
            $sql .= " AND he.employment_status = :st";
            $params['st'] = $statusFilter;
        }

        if ($transferOnly === 1) {
            $sql .= " AND he.department_transfer_flag = 1";
        }

        $sql .= " ORDER BY he.department_transfer_flag DESC, he.id ASC";

        $employees = Database::query($sql, $params);

        // Metrics
        $totalEmployees = (int)(Database::fetchOne("SELECT COUNT(*) as c FROM hr_employees")['c'] ?? 0);
        $totalActive = (int)(Database::fetchOne("SELECT COUNT(*) as c FROM hr_employees WHERE employment_status = 'ACTIVE'")['c'] ?? 0);
        $transfersCount = (int)(Database::fetchOne("SELECT COUNT(*) as c FROM hr_employees WHERE department_transfer_flag = 1")['c'] ?? 0);
        $assignedToClearance = (int)(Database::fetchOne("SELECT COUNT(*) as c FROM hr_employees WHERE user_id IS NOT NULL")['c'] ?? 0);

        // Distinct departments for filter
        $departments = Database::query("SELECT DISTINCT department FROM hr_employees ORDER BY department ASC");
        $offices = Database::query("SELECT id, sequence_number, name FROM offices ORDER BY sequence_number ASC");

        // Recent sync logs
        $recentSyncs = Database::query(
            "SELECT esh.*, u.username as performed_by
             FROM employee_sync_history esh
             LEFT JOIN users u ON esh.performed_by_user_id = u.id
             ORDER BY esh.synced_at DESC LIMIT 6"
        );

        Response::view('admin.employees.index', [
            'layout' => 'app',
            'pageTitle' => 'HR Employee Management & Sync',
            'employees' => $employees,
            'departments' => array_column($departments, 'department'),
            'offices' => $offices,
            'filters' => [
                'search' => $search,
                'department' => $deptFilter,
                'status' => $statusFilter,
                'transfers' => $transferOnly,
            ],
            'metrics' => [
                'total' => $totalEmployees,
                'active' => $totalActive,
                'transfers' => $transfersCount,
                'assigned' => $assignedToClearance,
            ],
            'recentSyncs' => $recentSyncs,
        ]);
    }

    /**
     * Show manual employee creation form.
     */
    public function showCreate(Request $request): void
    {
        $offices = Database::query("SELECT id, sequence_number, name FROM offices ORDER BY sequence_number ASC");
        $departments = Database::query("SELECT DISTINCT department FROM hr_employees ORDER BY department ASC");

        Response::view('admin.employees.create', [
            'layout' => 'app',
            'pageTitle' => 'Manual Employee Registration',
            'offices' => $offices,
            'departments' => array_column($departments, 'department'),
        ]);
    }

    /**
     * Process manual employee registration.
     */
    public function store(Request $request): void
    {
        $adminUserId = Session::userId();

        try {
            $res = HrEmployeeSyncService::registerManualEmployee($request->all(), $adminUserId);
            AuditService::log('EMPLOYEE_MANUALLY_REGISTERED', 'hr_employees', $res['id'], "HR ID: {$res['hr_employee_id']}");
            Session::flash('success', "Employee {$res['hr_employee_id']} successfully registered in HR directory.");
            Response::redirect('/admin/employees');
        } catch (\InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
            Response::redirect('/admin/employees/create');
        } catch (Throwable $e) {
            Session::flash('error', 'Registration failed: ' . $e->getMessage());
            Response::redirect('/admin/employees/create');
        }
    }

    /**
     * Trigger automatic HR synchronization.
     */
    public function sync(Request $request): void
    {
        $adminUserId = Session::userId();
        $syncService = new HrEmployeeSyncService();
        $result = $syncService->syncAllEmployees($adminUserId);

        if ($result->errorMessage) {
            Session::flash('error', 'HR Synchronization error: ' . $result->errorMessage);
        } else {
            $msg = "HR Sync Complete: {$result->totalFetched} records checked. Created: {$result->createdCount}, Updated: {$result->updatedCount}, Transfers Detected: {$result->transfersDetected}, Inactive Accounts Suspended: {$result->suspendedCount} (Duration: {$result->durationMs}ms).";
            Session::flash('success', $msg);
        }

        Response::redirect('/admin/employees');
    }

    /**
     * Assign office and clearance role to an HR employee.
     */
    public function assignRole(Request $request): void
    {
        $employeeId = (int)$request->input('employee_id');
        $officeId = (int)$request->input('office_id');
        $role = trim((string)$request->input('role', 'office_staff'));
        $username = trim((string)$request->input('username', ''));
        $password = (string)$request->input('password', '');

        $emp = Database::fetchOne("SELECT * FROM hr_employees WHERE id = :id LIMIT 1", ['id' => $employeeId]);
        if (!$emp) {
            Session::flash('error', 'Employee record not found.');
            Response::redirect('/admin/employees');
        }

        try {
            Database::transaction(function () use ($emp, $officeId, $role, $username, $password) {
                // If user account already linked
                $userId = $emp['user_id'];
                if (!$userId) {
                    $existingUser = Database::fetchOne(
                        "SELECT id FROM users WHERE hr_employee_id = :hid OR username = :uname LIMIT 1",
                        ['hid' => $emp['hr_employee_id'], 'uname' => $username]
                    );

                    if ($existingUser) {
                        $userId = (int)$existingUser['id'];
                    }
                }

                if (!$userId) {
                    if (empty($username) || empty($password)) {
                        throw new \InvalidArgumentException("Username and initial password are required to create a new clearance staff login.");
                    }

                    // Create user
                    Database::execute(
                        "INSERT INTO users (
                            username, password_hash, full_name, email, phone, role, is_active, hr_employee_id, created_at
                        ) VALUES (
                            :uname, :hash, :name, :email, :phone, :role, 1, :hid, CURRENT_TIMESTAMP
                        )",
                        [
                            'uname' => strtolower($username),
                            'hash' => password_hash($password, PASSWORD_BCRYPT),
                            'name' => $emp['full_name'],
                            'email' => $emp['email'],
                            'phone' => $emp['phone'],
                            'role' => $role,
                            'hid' => $emp['hr_employee_id'],
                        ]
                    );
                    $userId = (int)Database::lastInsertId();
                } else {
                    // Update user role and status
                    Database::execute(
                        "UPDATE users SET role = :role, is_active = 1, hr_employee_id = :hid WHERE id = :uid",
                        ['role' => $role, 'hid' => $emp['hr_employee_id'], 'uid' => $userId]
                    );
                }

                // Link in staff_offices
                Database::execute("DELETE FROM staff_offices WHERE user_id = :uid", ['uid' => $userId]);
                Database::execute(
                    "INSERT INTO staff_offices (user_id, office_id, assigned_at) VALUES (:uid, :oid, CURRENT_TIMESTAMP)",
                    ['uid' => $userId, 'oid' => $officeId]
                );

                // Update hr_employees link and suggested office
                Database::execute(
                    "UPDATE hr_employees SET user_id = :uid, suggested_office_id = :oid, department_transfer_flag = 0 WHERE id = :id",
                    ['uid' => $userId, 'oid' => $officeId, 'id' => $emp['id']]
                );

                AuditService::log('EMPLOYEE_ROLE_ASSIGNED', 'hr_employees', $emp['id'], "Assigned to Office #{$officeId} as {$role}");
            });

            Session::flash('success', "Office role successfully assigned for {$emp['full_name']}.");
        } catch (\InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
        } catch (Throwable $e) {
            Session::flash('error', "Assignment error: " . $e->getMessage());
        }

        Response::redirect('/admin/employees');
    }

    /**
     * Toggle employee active status (with preservation of historical approvals).
     */
    public function toggleStatus(Request $request, string $id): void
    {
        $employeeId = (int)$id;
        $emp = Database::fetchOne("SELECT * FROM hr_employees WHERE id = :id LIMIT 1", ['id' => $employeeId]);

        if (!$emp) {
            Session::flash('error', 'Employee record not found.');
            Response::redirect('/admin/employees');
        }

        $newStatus = ($emp['employment_status'] === 'ACTIVE') ? 'INACTIVE' : 'ACTIVE';
        $userActive = ($newStatus === 'ACTIVE') ? 1 : 0;

        Database::execute(
            "UPDATE hr_employees SET employment_status = :st, updated_at = CURRENT_TIMESTAMP WHERE id = :id",
            ['st' => $newStatus, 'id' => $employeeId]
        );

        if ($emp['user_id'] || $emp['hr_employee_id']) {
            Database::execute(
                "UPDATE users SET is_active = :act WHERE id = :uid OR hr_employee_id = :hid",
                ['act' => $userActive, 'uid' => $emp['user_id'] ?? 0, 'hid' => $emp['hr_employee_id']]
            );
        }

        AuditService::log('EMPLOYEE_STATUS_TOGGLED', 'hr_employees', $employeeId, "Status set to {$newStatus}. Historical approvals preserved.");
        Session::flash('success', "Employee status updated to {$newStatus}. User login access " . ($userActive ? 'enabled' : 'suspended') . ".");
        Response::redirect('/admin/employees');
    }
}
