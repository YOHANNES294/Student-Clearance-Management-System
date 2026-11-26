<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-primary mb-1"><?= __('notifications') ?></h3>
        <p class="text-muted small mb-0">System updates, clearance stage progress, and institutional announcements</p>
    </div>
</div>

<div class="card gc-card shadow-sm">
    <div class="card-body p-0">
        <?php if (empty($notifications)): ?>
            <div class="text-center py-5 text-muted">
                <i class="bi bi-bell-slash fs-1 d-block mb-2 text-secondary"></i>
                <p class="mb-0">You have no notifications at this time.</p>
            </div>
        <?php else: ?>
            <div class="list-group list-group-flush">
                <?php foreach ($notifications as $n): ?>
                    <div class="list-group-item p-3 border-bottom <?= empty($n['is_read']) ? 'bg-light' : '' ?>">
                        <div class="d-flex w-100 justify-content-between align-items-center mb-1">
                            <h6 class="fw-bold mb-0 text-primary">
                                <i class="bi bi-info-circle me-1"></i>
                                <?= htmlspecialchars($n['title'], ENT_QUOTES, 'UTF-8') ?>
                            </h6>
                            <small class="text-muted"><?= date('M d, Y H:i', strtotime($n['created_at'])) ?></small>
                        </div>
                        <p class="mb-1 text-secondary"><?= nl2br(htmlspecialchars($n['message'], ENT_QUOTES, 'UTF-8')) ?></p>
                        <?php if (!empty($n['link'])): ?>
                            <a href="<?= htmlspecialchars($n['link'], ENT_QUOTES, 'UTF-8') ?>" class="btn btn-sm btn-outline-primary mt-1">View Details</a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
