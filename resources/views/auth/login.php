<form action="/login" method="POST" class="needs-validation" novalidate>
    <?= \App\Helpers\Csrf::field() ?>

    <div class="mb-3">
        <label for="username" class="form-label fw-semibold text-secondary small"><?= __('username') ?></label>
        <div class="input-group">
            <span class="input-group-text bg-light text-muted"><i class="bi bi-person"></i></span>
            <input type="text" class="form-control" id="username" name="username" placeholder="e.g. GC/1001/18 or registrar" required autofocus>
        </div>
    </div>

    <div class="mb-3">
        <div class="d-flex justify-content-between align-items-center mb-1">
            <label for="password" class="form-label fw-semibold text-secondary small mb-0"><?= __('password') ?></label>
            <a href="/password/reset" class="text-decoration-none small text-primary"><?= __('forgot_password') ?></a>
        </div>
        <div class="input-group">
            <span class="input-group-text bg-light text-muted"><i class="bi bi-lock"></i></span>
            <input type="password" class="form-control" id="password" name="password" placeholder="••••••••" required>
        </div>
    </div>

    <div class="d-grid mt-4">
        <button type="submit" class="btn btn-primary py-2 fw-semibold">
            <i class="bi bi-box-arrow-in-right me-1"></i> <?= __('sign_in') ?>
        </button>
    </div>
</form>

<div class="mt-4 pt-3 border-top text-center text-muted small">
    <p class="mb-1"><strong>Quick Demo Credentials:</strong></p>
    <div class="badge bg-light text-dark p-2 text-start d-block font-monospace">
        <div><strong>Student:</strong> student1 / Student@12345</div>
        <div><strong>Staff:</strong> staff_record / Staff@12345</div>
        <div><strong>Registrar:</strong> registrar / Registrar@12345</div>
        <div><strong>Admin:</strong> admin / Admin@12345</div>
    </div>
</div>
