<form action="/password/reset" method="POST">
    <?= \App\Helpers\Csrf::field() ?>

    <p class="text-muted small mb-4">
        Enter your Username or Student ID code along with an official explanation. The Registrar will review your institutional record and issue a temporary login credential.
    </p>

    <div class="mb-3">
        <label for="username" class="form-label fw-semibold text-secondary small"><?= __('username') ?></label>
        <div class="input-group">
            <span class="input-group-text bg-light text-muted"><i class="bi bi-person"></i></span>
            <input type="text" class="form-control" id="username" name="username" placeholder="e.g. GC/1001/18" required autofocus>
        </div>
    </div>

    <div class="mb-4">
        <label for="reason" class="form-label fw-semibold text-secondary small">Reason for Password Reset</label>
        <textarea class="form-control" id="reason" name="reason" rows="3" placeholder="Provide justification (e.g. Forgotten password, device lost, credential expired)" required></textarea>
    </div>

    <div class="d-grid gap-2">
        <button type="submit" class="btn btn-primary py-2 fw-semibold">
            <i class="bi bi-send-fill me-1"></i> Submit Reset Request
        </button>
        <a href="/login" class="btn btn-light py-2 text-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back to Login
        </a>
    </div>
</form>
