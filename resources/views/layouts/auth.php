<?php

use App\Helpers\I18n;
use App\Helpers\Session;

$currentLocale = I18n::getLocale();
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($currentLocale, ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? __('login_title') ?? __('app_name'), ENT_QUOTES, 'UTF-8') ?></title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/assets/css/style.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }
        .auth-card {
            background: #ffffff;
            border-radius: 14px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.25);
            width: 100%;
            max-width: 460px;
            overflow: hidden;
        }
        .auth-header {
            background-color: #1e3a8a;
            color: #ffffff;
            padding: 2rem 2rem 1.5rem;
            text-align: center;
        }
        .auth-body {
            padding: 2rem;
        }
    </style>
</head>
<body>
    <div class="auth-card">
        <div class="auth-header">
            <div class="d-inline-flex p-3 rounded-circle bg-white text-primary mb-3 shadow-sm">
                <i class="bi bi-mortarboard-fill fs-2"></i>
            </div>
            <h4 class="fw-bold mb-1">Global College</h4>
            <p class="mb-0 text-white-50 small"><?= __('app_name') ?> (Ambo Campus)</p>

            <!-- Language Switcher in Auth -->
            <div class="d-flex justify-content-center gap-2 mt-3">
                <a href="/lang/en" class="badge rounded-pill text-decoration-none <?= $currentLocale === 'en' ? 'bg-warning text-dark' : 'bg-white bg-opacity-25 text-white' ?>">EN</a>
                <a href="/lang/am" class="badge rounded-pill text-decoration-none <?= $currentLocale === 'am' ? 'bg-warning text-dark' : 'bg-white bg-opacity-25 text-white' ?>">አማ</a>
                <a href="/lang/om" class="badge rounded-pill text-decoration-none <?= $currentLocale === 'om' ? 'bg-warning text-dark' : 'bg-white bg-opacity-25 text-white' ?>">OM</a>
            </div>
        </div>

        <div class="auth-body">
            <!-- Flash Messages -->
            <?php if (Session::hasFlash('success')): ?>
                <div class="alert alert-success d-flex align-items-center gap-2 py-2" role="alert">
                    <i class="bi bi-check-circle-fill"></i>
                    <div><?= htmlspecialchars(Session::getFlash('success'), ENT_QUOTES, 'UTF-8') ?></div>
                </div>
            <?php endif; ?>

            <?php if (Session::hasFlash('error')): ?>
                <div class="alert alert-danger d-flex align-items-center gap-2 py-2" role="alert">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <div><?= htmlspecialchars(Session::getFlash('error'), ENT_QUOTES, 'UTF-8') ?></div>
                </div>
            <?php endif; ?>

            <?php if (Session::hasFlash('warning')): ?>
                <div class="alert alert-warning d-flex align-items-center gap-2 py-2" role="alert">
                    <i class="bi bi-exclamation-circle-fill"></i>
                    <div><?= htmlspecialchars(Session::getFlash('warning'), ENT_QUOTES, 'UTF-8') ?></div>
                </div>
            <?php endif; ?>

            <?= $content ?>
        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
