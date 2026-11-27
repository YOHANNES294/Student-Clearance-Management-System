<?php

use App\Helpers\Request;
use App\Helpers\Session;

$user = Session::user();
$role = $user['role'] ?? 'student';
$currentPath = (new Request())->getPath();
?>

<div class="d-flex flex-column gap-1">
    <?php if ($role === 'student'): ?>
        <small class="text-uppercase text-muted fw-bold px-3 py-1" style="font-size: 0.72rem;">Student Portal</small>
        <a href="/student/dashboard" class="nav-link <?= $currentPath === '/student/dashboard' ? 'active' : '' ?>">
            <i class="bi bi-grid-fill"></i> <?= __('dashboard') ?>
        </a>
        <a href="/clearance/new" class="nav-link <?= $currentPath === '/clearance/new' ? 'active' : '' ?>">
            <i class="bi bi-plus-circle-fill"></i> <?= __('new_request') ?>
        </a>
        <a href="/clearance/track" class="nav-link <?= str_starts_with($currentPath, '/clearance/track') ? 'active' : '' ?>">
            <i class="bi bi-diagram-3-fill"></i> <?= __('track_clearance') ?>
        </a>
        <a href="/student/certificates" class="nav-link <?= $currentPath === '/student/certificates' ? 'active' : '' ?>">
            <i class="bi bi-patch-check-fill"></i> <?= __('my_certificates') ?>
        </a>
        <a href="/student/appeals" class="nav-link <?= str_starts_with($currentPath, '/student/appeals') ? 'active' : '' ?>">
            <i class="bi bi-shield-exclamation"></i> <?= __('appeals') ?>
        </a>

    <?php elseif ($role === 'office_staff'): ?>
        <small class="text-uppercase text-muted fw-bold px-3 py-1" style="font-size: 0.72rem;">Office Portal</small>
        <a href="/office/dashboard" class="nav-link <?= $currentPath === '/office/dashboard' ? 'active' : '' ?>">
            <i class="bi bi-speedometer2"></i> <?= __('dashboard') ?>
        </a>
        <a href="/office/requests" class="nav-link <?= $currentPath === '/office/requests' ? 'active' : '' ?>">
            <i class="bi bi-inbox-fill"></i> Actionable Requests
        </a>
        <a href="/office/history" class="nav-link <?= $currentPath === '/office/history' ? 'active' : '' ?>">
            <i class="bi bi-clock-history"></i> Approval History
        </a>

    <?php elseif ($role === 'registrar'): ?>
        <small class="text-uppercase text-muted fw-bold px-3 py-1" style="font-size: 0.72rem;">Registrar Portal</small>
        <a href="/registrar/dashboard" class="nav-link <?= $currentPath === '/registrar/dashboard' ? 'active' : '' ?>">
            <i class="bi bi-bar-chart-line-fill"></i> <?= __('dashboard') ?>
        </a>
        <a href="/registrar/requests" class="nav-link <?= str_starts_with($currentPath, '/registrar/requests') ? 'active' : '' ?>">
            <i class="bi bi-folder-fill"></i> <?= __('clearance_requests') ?>
        </a>
        <a href="/registrar/appeals" class="nav-link <?= str_starts_with($currentPath, '/registrar/appeals') ? 'active' : '' ?>">
            <i class="bi bi-shield-exclamation"></i> <?= __('appeals') ?>
        </a>
        <a href="/registrar/students" class="nav-link <?= $currentPath === '/registrar/students' ? 'active' : '' ?>">
            <i class="bi bi-people-fill"></i> <?= __('students') ?>
        </a>
        <a href="/registrar/students/import" class="nav-link <?= $currentPath === '/registrar/students/import' ? 'active' : '' ?>">
            <i class="bi bi-file-earmark-spreadsheet-fill"></i> <?= __('import_students') ?>
        </a>
        <a href="/registrar/certificates" class="nav-link <?= $currentPath === '/registrar/certificates' ? 'active' : '' ?>">
            <i class="bi bi-award-fill"></i> Certificates Registry
        </a>
        <a href="/registrar/reports" class="nav-link <?= $currentPath === '/registrar/reports' ? 'active' : '' ?>">
            <i class="bi bi-pie-chart-fill"></i> <?= __('reports') ?>
        </a>

    <?php elseif ($role === 'admin'): ?>
        <small class="text-uppercase text-muted fw-bold px-3 py-1" style="font-size: 0.72rem;">Admin Console</small>
        <a href="/admin/dashboard" class="nav-link <?= $currentPath === '/admin/dashboard' ? 'active' : '' ?>">
            <i class="bi bi-speedometer2"></i> <?= __('dashboard') ?>
        </a>
        <a href="/admin/users" class="nav-link <?= str_starts_with($currentPath, '/admin/users') ? 'active' : '' ?>">
            <i class="bi bi-people-fill"></i> <?= __('users_management') ?>
        </a>
        <a href="/admin/integrations" class="nav-link <?= str_starts_with($currentPath, '/admin/integrations') ? 'active' : '' ?>">
            <i class="bi bi-hdd-network-fill"></i> Institutional Integrations
        </a>
        <a href="/admin/employees" class="nav-link <?= str_starts_with($currentPath, '/admin/employees') ? 'active' : '' ?>">
            <i class="bi bi-person-badge-fill"></i> HR Employees & Sync
        </a>
        <a href="/admin/offices" class="nav-link <?= $currentPath === '/admin/offices' ? 'active' : '' ?>">
            <i class="bi bi-building"></i> <?= __('offices') ?>
        </a>
        <a href="/admin/password-resets" class="nav-link <?= $currentPath === '/admin/password-resets' ? 'active' : '' ?>">
            <i class="bi bi-key-fill"></i> Password Resets
        </a>
        <a href="/admin/settings" class="nav-link <?= $currentPath === '/admin/settings' ? 'active' : '' ?>">
            <i class="bi bi-sliders"></i> System Settings
        </a>
        <a href="/admin/audit-logs" class="nav-link <?= $currentPath === '/admin/audit-logs' ? 'active' : '' ?>">
            <i class="bi bi-journal-text"></i> <?= __('audit_logs') ?>
        </a>
    <?php endif; ?>

    <hr class="my-2">
    <a href="/profile" class="nav-link <?= $currentPath === '/profile' ? 'active' : '' ?>">
        <i class="bi bi-person-circle"></i> <?= __('profile') ?>
    </a>
    <a href="/password/change" class="nav-link <?= $currentPath === '/password/change' ? 'active' : '' ?>">
        <i class="bi bi-shield-lock-fill"></i> <?= __('change_password') ?>
    </a>
</div>
