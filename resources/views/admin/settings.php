<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-primary mb-1">System Settings</h3>
        <p class="text-muted small mb-0">Configure institution metadata, active academic period, and operational parameters</p>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card gc-card shadow-sm">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="fw-bold mb-0 text-primary"><i class="bi bi-sliders me-2"></i>Global Configuration Parameters</h5>
            </div>
            <div class="card-body p-4">
                <form action="/admin/settings" method="POST">
                    <?= \App\Helpers\Csrf::field() ?>

                    <?php foreach ($settings as $s): ?>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-dark mb-1">
                                <?= ucwords(str_replace('_', ' ', htmlspecialchars($s['setting_key'], ENT_QUOTES, 'UTF-8'))) ?>
                            </label>
                            <input type="text" name="<?= htmlspecialchars($s['setting_key'], ENT_QUOTES, 'UTF-8') ?>" class="form-control" value="<?= htmlspecialchars($s['setting_value'], ENT_QUOTES, 'UTF-8') ?>" required>
                            <?php if (!empty($s['description'])): ?>
                                <div class="form-text small text-muted"><?= htmlspecialchars($s['description'], ENT_QUOTES, 'UTF-8') ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>

                    <div class="d-flex justify-content-end mt-4">
                        <button type="submit" class="btn btn-primary px-4 fw-semibold">
                            <i class="bi bi-save me-1"></i> Save Configuration
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
