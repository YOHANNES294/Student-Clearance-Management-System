<?php

use App\Helpers\I18n;
use App\Helpers\Session;

$user = Session::user();
$role = $user['role'] ?? 'student';
$currentLocale = I18n::getLocale();

// Fetch unread notification count
$unreadCount = 0;
if ($user) {
    try {
        $notifData = \App\Services\Database::fetchOne(
            "SELECT COUNT(*) as unread FROM notifications WHERE user_id = :uid AND is_read = 0",
            ['uid' => $user['id']]
        );
        $unreadCount = (int)($notifData['unread'] ?? 0);
    } catch (\Throwable $e) {
        $unreadCount = 0;
    }
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($currentLocale, ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? __('app_name'), ENT_QUOTES, 'UTF-8') ?> - Global College</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Custom Theme Styles -->
    <link href="/assets/css/style.css" rel="stylesheet">
    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <!-- Top Navigation Bar -->
    <header class="navbar navbar-expand-lg gc-navbar sticky-top">
        <div class="container-fluid px-3 px-lg-4">
            <button class="navbar-toggler border-0 text-white me-2 d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarOffcanvas">
                <i class="bi bi-list fs-3"></i>
            </button>

            <a class="navbar-brand gc-brand me-auto" href="/">
                <i class="bi bi-mortarboard-fill fs-3 text-warning"></i>
                <div class="d-flex flex-column">
                    <span class="lh-1"><?= __('app_short_name') ?></span>
                    <small class="text-white-50" style="font-size: 0.72rem;"><?= __('campus_title') ?></small>
                </div>
            </a>

            <div class="d-flex align-items-center gap-2 gap-md-3">
                <!-- Language Switcher -->
                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-light dropdown-toggle d-flex align-items-center gap-1" type="button" data-bs-toggle="dropdown">
                        <i class="bi bi-globe2"></i>
                        <span class="d-none d-sm-inline">
                            <?= $currentLocale === 'am' ? 'አማርኛ' : ($currentLocale === 'om' ? 'Afaan Oromoo' : 'English') ?>
                        </span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li><a class="dropdown-item <?= $currentLocale === 'en' ? 'active fw-bold' : '' ?>" href="/lang/en">English</a></li>
                        <li><a class="dropdown-item <?= $currentLocale === 'am' ? 'active fw-bold' : '' ?>" href="/lang/am">አማርኛ (Amharic)</a></li>
                        <li><a class="dropdown-item <?= $currentLocale === 'om' ? 'active fw-bold' : '' ?>" href="/lang/om">Afaan Oromoo</a></li>
                    </ul>
                </div>

                <!-- Notifications -->
                <a href="/notifications" class="btn btn-sm btn-outline-light position-relative" title="<?= __('notifications') ?>">
                    <i class="bi bi-bell"></i>
                    <?php if ($unreadCount > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                            <?= $unreadCount ?>
                            <span class="visually-hidden">unread notifications</span>
                        </span>
                    <?php endif; ?>
                </a>

                <!-- User Dropdown -->
                <div class="dropdown">
                    <button class="btn btn-sm btn-light dropdown-toggle d-flex align-items-center gap-2 fw-semibold" type="button" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle fs-5 text-primary"></i>
                        <span class="d-none d-md-inline"><?= htmlspecialchars($user['full_name'] ?? 'User', ENT_QUOTES, 'UTF-8') ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li class="px-3 py-2 border-bottom">
                            <div class="fw-bold text-truncate" style="max-width: 180px;"><?= htmlspecialchars($user['full_name'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                            <small class="badge bg-primary text-uppercase"><?= htmlspecialchars($user['role'] ?? '', ENT_QUOTES, 'UTF-8') ?></small>
                        </li>
                        <li><a class="dropdown-item py-2" href="/profile"><i class="bi bi-person me-2"></i><?= __('profile') ?></a></li>
                        <li><a class="dropdown-item py-2" href="/password/change"><i class="bi bi-key me-2"></i><?= __('change_password') ?></a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="/logout" method="POST" class="m-0">
                                <?= \App\Helpers\Csrf::field() ?>
                                <button type="submit" class="dropdown-item py-2 text-danger"><i class="bi bi-box-arrow-right me-2"></i><?= __('logout') ?></button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </header>

    <div class="container-fluid">
        <div class="row">
            <!-- Desktop Sidebar -->
            <nav class="col-lg-2 d-none d-lg-block gc-sidebar p-3">
                <?php require RESOURCES_PATH . '/views/layouts/sidebar_nav.php'; ?>
            </nav>

            <!-- Mobile Offcanvas Sidebar -->
            <div class="offcanvas offcanvas-start" tabindex="-1" id="sidebarOffcanvas">
                <div class="offcanvas-header bg-primary text-white">
                    <h5 class="offcanvas-title d-flex align-items-center gap-2">
                        <i class="bi bi-mortarboard-fill text-warning"></i> <?= __('app_short_name') ?>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
                </div>
                <div class="offcanvas-body p-3">
                    <?php require RESOURCES_PATH . '/views/layouts/sidebar_nav.php'; ?>
                </div>
            </div>

            <!-- Main Content Area -->
            <main class="col-lg-10 ms-sm-auto px-md-4 py-4">
                <!-- Flash Messages -->
                <?php if (Session::hasFlash('success')): ?>
                    <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
                        <i class="bi bi-check-circle-fill fs-5"></i>
                        <div><?= htmlspecialchars(Session::getFlash('success'), ENT_QUOTES, 'UTF-8') ?></div>
                        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (Session::hasFlash('error')): ?>
                    <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
                        <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                        <div><?= htmlspecialchars(Session::getFlash('error'), ENT_QUOTES, 'UTF-8') ?></div>
                        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (Session::hasFlash('warning')): ?>
                    <div class="alert alert-warning alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
                        <i class="bi bi-exclamation-circle-fill fs-5"></i>
                        <div><?= htmlspecialchars(Session::getFlash('warning'), ENT_QUOTES, 'UTF-8') ?></div>
                        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (Session::hasFlash('info')): ?>
                    <div class="alert alert-info alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
                        <i class="bi bi-info-circle-fill fs-5"></i>
                        <div><?= htmlspecialchars(Session::getFlash('info'), ENT_QUOTES, 'UTF-8') ?></div>
                        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Page Body Content -->
                <?= $content ?>

                <!-- Institutional Footer -->
                <footer class="mt-5 pt-4 pb-2 border-top text-center text-muted small">
                    <p class="mb-1">&copy; <?= date('Y') ?> Global College Ambo Campus. All Rights Reserved.</p>
                    <p class="text-secondary">Official Web-Based Clearance & Institutional Document Verification System</p>
                </footer>
            </main>
        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
