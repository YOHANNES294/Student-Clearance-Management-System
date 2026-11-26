<?php
use App\Helpers\Session;
$user = Session::user();
?>
<div class="row justify-content-center">
    <div class="col-md-8 col-lg-7">
        <div class="card gc-card shadow-sm">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-primary d-flex align-items-center gap-2">
                    <i class="bi bi-person-badge"></i> <?= __('profile') ?>
                </h5>
                <span class="badge bg-primary text-uppercase"><?= htmlspecialchars($user['role'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div class="card-body p-4">
                <div class="d-flex align-items-center gap-3 mb-4 p-3 bg-light rounded-3">
                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 56px; height: 56px; font-size: 1.5rem;">
                        <i class="bi bi-person-fill"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-0"><?= htmlspecialchars($user['full_name'] ?? '', ENT_QUOTES, 'UTF-8') ?></h5>
                        <div class="text-muted small">@<?= htmlspecialchars($user['username'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-sm-6">
                        <label class="form-label text-muted small fw-semibold">Email Address</label>
                        <div class="fw-medium"><?= htmlspecialchars($user['email'] ?? 'Not set', ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label text-muted small fw-semibold">Phone Number</label>
                        <div class="fw-medium"><?= htmlspecialchars($user['phone'] ?? 'Not set', ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label text-muted small fw-semibold">Preferred Language</label>
                        <div class="fw-medium text-uppercase"><?= htmlspecialchars($user['preferred_language'] ?? 'en', ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label text-muted small fw-semibold">Account Role</label>
                        <div class="fw-medium text-capitalize"><?= str_replace('_', ' ', htmlspecialchars($user['role'] ?? '', ENT_QUOTES, 'UTF-8')) ?></div>
                    </div>
                </div>

                <hr class="my-4">

                <div class="d-flex justify-content-between align-items-center">
                    <span class="text-muted small">Security & Credentials</span>
                    <a href="/password/change" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-key me-1"></i> <?= __('change_password') ?>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
