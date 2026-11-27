<?php

use App\Controllers\AdminController;
use App\Controllers\AppealController;
use App\Controllers\AuthController;
use App\Controllers\EmployeeManagementController;
use App\Controllers\IntegrationDashboardController;
use App\Controllers\LanguageController;
use App\Controllers\NotificationController;
use App\Controllers\OfficeApprovalController;
use App\Controllers\PublicVerificationController;
use App\Controllers\RegistrarController;
use App\Controllers\StudentClearanceController;
use App\Controllers\StudentManagementController;
use App\Helpers\Request;
use App\Helpers\Response;
use App\Helpers\Session;
use App\Router;

// Root landing route
Router::get('/', function (Request $req) {
    if (!Session::check()) {
        Response::redirect('/login');
    }
    $role = Session::userRole();
    switch ($role) {
        case 'admin':
            Response::redirect('/admin/dashboard');
        case 'registrar':
            Response::redirect('/registrar/dashboard');
        case 'office_staff':
            Response::redirect('/office/dashboard');
        case 'student':
        default:
            Response::redirect('/student/dashboard');
    }
});

// Language Switcher
Router::get('/lang/{locale}', [LanguageController::class, 'switchLocale']);
Router::get('/locale/{locale}', [LanguageController::class, 'switchLocale']);

// Public Certificate Verification
Router::get('/verify/{token}', [PublicVerificationController::class, 'verify']);

// Authentication Routes
Router::get('/login', [AuthController::class, 'showLogin'])->middleware('guest');
Router::post('/login', [AuthController::class, 'login'])->middleware(['guest', 'csrf']);
Router::post('/logout', [AuthController::class, 'logout'])->middleware(['auth', 'csrf']);

Router::get('/password/reset', [AuthController::class, 'showResetRequest'])->middleware('guest');
Router::post('/password/reset', [AuthController::class, 'submitResetRequest'])->middleware(['guest', 'csrf']);

// Common Authenticated User Routes
Router::get('/profile', [AuthController::class, 'profile'])->middleware('auth');
Router::get('/password/change', [AuthController::class, 'showChangePassword'])->middleware('auth');
Router::post('/password/change', [AuthController::class, 'changePassword'])->middleware(['auth', 'csrf']);
Router::get('/notifications', [NotificationController::class, 'index'])->middleware('auth');

// Secure Receipt Access
Router::get('/clearance/receipt/{id}', [StudentClearanceController::class, 'viewReceipt'])->middleware('auth');

// Student Portal Routes
Router::get('/student/dashboard', [StudentClearanceController::class, 'dashboard'])->middleware(['auth', 'role:student']);
Router::get('/clearance/new', [StudentClearanceController::class, 'showNewRequest'])->middleware(['auth', 'role:student']);
Router::post('/clearance/new', [StudentClearanceController::class, 'submitRequest'])->middleware(['auth', 'role:student', 'csrf']);
Router::get('/clearance/track', [StudentClearanceController::class, 'track'])->middleware(['auth', 'role:student']);
Router::get('/clearance/track/{id}', [StudentClearanceController::class, 'track'])->middleware(['auth', 'role:student']);
Router::post('/clearance/resubmit/{id}', [StudentClearanceController::class, 'resubmit'])->middleware(['auth', 'role:student', 'csrf']);
Router::get('/student/certificates', [StudentClearanceController::class, 'certificates'])->middleware(['auth', 'role:student']);
Router::get('/clearance/certificate/{id}', [StudentClearanceController::class, 'viewCertificate'])->middleware('auth');

Router::get('/student/appeals', [AppealController::class, 'index'])->middleware(['auth', 'role:student']);
Router::get('/student/appeals/new/{requestId}', [AppealController::class, 'showNew'])->middleware(['auth', 'role:student']);
Router::post('/student/appeals/new/{requestId}', [AppealController::class, 'submit'])->middleware(['auth', 'role:student', 'csrf']);

// Office Staff Signatory Routes
Router::get('/office/dashboard', [OfficeApprovalController::class, 'dashboard'])->middleware(['auth', 'role:office_staff']);
Router::get('/office/requests', [OfficeApprovalController::class, 'actionableRequests'])->middleware(['auth', 'role:office_staff']);
Router::get('/office/requests/{id}', [OfficeApprovalController::class, 'reviewRequest'])->middleware(['auth', 'role:office_staff']);
Router::post('/office/requests/{id}/approve', [OfficeApprovalController::class, 'approve'])->middleware(['auth', 'role:office_staff', 'csrf']);
Router::post('/office/requests/{id}/reject', [OfficeApprovalController::class, 'reject'])->middleware(['auth', 'role:office_staff', 'csrf']);
Router::get('/office/history', [OfficeApprovalController::class, 'history'])->middleware(['auth', 'role:office_staff']);
Router::post('/office/requests/{id}/refresh-verification', [OfficeApprovalController::class, 'refreshVerification'])->middleware(['auth', 'role:office_staff', 'csrf']);

// Registrar Routes (Accessible by Registrar and Admin)
Router::get('/registrar/dashboard', [RegistrarController::class, 'dashboard'])->middleware(['auth', 'role:registrar,admin']);
Router::get('/registrar/requests', [RegistrarController::class, 'requests'])->middleware(['auth', 'role:registrar,admin']);
Router::get('/registrar/requests/{id}', [RegistrarController::class, 'showRequest'])->middleware(['auth', 'role:registrar,admin']);
Router::get('/registrar/certificates', [RegistrarController::class, 'certificates'])->middleware(['auth', 'role:registrar,admin']);
Router::post('/registrar/certificates/{id}/revoke', [RegistrarController::class, 'revokeCertificate'])->middleware(['auth', 'role:registrar,admin', 'csrf']);

Router::get('/registrar/students', [StudentManagementController::class, 'index'])->middleware(['auth', 'role:registrar,admin']);
Router::get('/registrar/students/import', [StudentManagementController::class, 'showImport'])->middleware(['auth', 'role:registrar,admin']);
Router::post('/registrar/students/import', [StudentManagementController::class, 'processImport'])->middleware(['auth', 'role:registrar,admin', 'csrf']);

Router::get('/registrar/appeals', [AppealController::class, 'registrarIndex'])->middleware(['auth', 'role:registrar,admin']);
Router::post('/registrar/appeals/{id}/decide', [AppealController::class, 'decide'])->middleware(['auth', 'role:registrar,admin', 'csrf']);

Router::get('/registrar/reports', [RegistrarController::class, 'reports'])->middleware(['auth', 'role:registrar,admin']);
Router::get('/registrar/reports/export-csv', [RegistrarController::class, 'exportCsv'])->middleware(['auth', 'role:registrar,admin']);

// Admin Console Routes
Router::get('/admin/dashboard', [AdminController::class, 'dashboard'])->middleware(['auth', 'role:admin']);
Router::get('/admin/users', [AdminController::class, 'users'])->middleware(['auth', 'role:admin']);
Router::post('/admin/users', [AdminController::class, 'createUser'])->middleware(['auth', 'role:admin', 'csrf']);
Router::post('/admin/users/{id}/toggle', [AdminController::class, 'toggleUserStatus'])->middleware(['auth', 'role:admin', 'csrf']);
Router::get('/admin/offices', [AdminController::class, 'offices'])->middleware(['auth', 'role:admin']);
Router::post('/admin/offices/assign', [AdminController::class, 'assignOffice'])->middleware(['auth', 'role:admin', 'csrf']);
Router::get('/admin/password-resets', [AdminController::class, 'passwordResets'])->middleware(['auth', 'role:admin']);
Router::post('/admin/password-resets/{id}', [AdminController::class, 'decidePasswordReset'])->middleware(['auth', 'role:admin', 'csrf']);
Router::get('/admin/settings', [AdminController::class, 'settings'])->middleware(['auth', 'role:admin']);
Router::post('/admin/settings', [AdminController::class, 'updateSettings'])->middleware(['auth', 'role:admin', 'csrf']);
Router::get('/admin/audit-logs', [AdminController::class, 'auditLogs'])->middleware(['auth', 'role:admin']);

// Institutional Data Integrations & HR Sync Routes
Router::get('/admin/integrations', [IntegrationDashboardController::class, 'index'])->middleware(['auth', 'role:admin']);
Router::post('/admin/integrations/health', [IntegrationDashboardController::class, 'checkHealth'])->middleware(['auth', 'role:admin', 'csrf']);
Router::post('/admin/integrations/sync/{id}', [IntegrationDashboardController::class, 'syncSource'])->middleware(['auth', 'role:admin', 'csrf']);

Router::get('/admin/employees', [EmployeeManagementController::class, 'index'])->middleware(['auth', 'role:admin']);
Router::get('/admin/employees/create', [EmployeeManagementController::class, 'showCreate'])->middleware(['auth', 'role:admin']);
Router::post('/admin/employees/store', [EmployeeManagementController::class, 'store'])->middleware(['auth', 'role:admin', 'csrf']);
Router::post('/admin/employees/sync', [EmployeeManagementController::class, 'sync'])->middleware(['auth', 'role:admin', 'csrf']);
Router::post('/admin/employees/assign-role', [EmployeeManagementController::class, 'assignRole'])->middleware(['auth', 'role:admin', 'csrf']);
Router::post('/admin/employees/{id}/toggle', [EmployeeManagementController::class, 'toggleStatus'])->middleware(['auth', 'role:admin', 'csrf']);
