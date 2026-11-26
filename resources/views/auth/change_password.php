<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card gc-card shadow-sm">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="fw-bold mb-0 text-primary d-flex align-items-center gap-2">
                    <i class="bi bi-shield-lock"></i> <?= __('change_password') ?>
                </h5>
            </div>
            <div class="card-body p-4">
                <?php if (!empty($mustChange)): ?>
                    <div class="alert alert-warning d-flex align-items-center gap-2 mb-4">
                        <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                        <div><?= __('must_change_password_notice') ?></div>
                    </div>
                <?php endif; ?>

                <form action="/password/change" method="POST">
                    <?= \App\Helpers\Csrf::field() ?>

                    <?php if (empty($mustChange)): ?>
                        <div class="mb-3">
                            <label for="current_password" class="form-label fw-semibold small"><?= __('current_password') ?></label>
                            <input type="password" class="form-control" id="current_password" name="current_password" required>
                        </div>
                    <?php endif; ?>

                    <div class="mb-3">
                        <label for="new_password" class="form-label fw-semibold small"><?= __('new_password') ?></label>
                        <input type="password" class="form-control" id="new_password" name="new_password" minlength="8" required>
                        <div class="form-text">Must be at least 8 characters long.</div>
                    </div>

                    <div class="mb-4">
                        <label for="confirm_password" class="form-label fw-semibold small"><?= __('confirm_password') ?></label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" minlength="8" required>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <?php if (empty($mustChange)): ?>
                            <a href="/" class="btn btn-outline-secondary"><?= __('cancel') ?></a>
                        <?php endif; ?>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold"><?= __('save') ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
