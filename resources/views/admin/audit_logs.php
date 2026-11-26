<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-primary mb-1">Audit & Activity Logs</h3>
        <p class="text-muted small mb-0">Traceable immutable security record of all system events and approvals</p>
    </div>
</div>

<div class="card gc-card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom mb-0">
                <thead>
                    <tr>
                        <th style="width: 140px;">Timestamp</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Entity</th>
                        <th>Details</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">No audit logs recorded yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($logs as $l): ?>
                            <tr>
                                <td class="small text-muted font-monospace"><?= date('Y-m-d H:i:s', strtotime($l['created_at'])) ?></td>
                                <td>
                                    <?php if (!empty($l['full_name'])): ?>
                                        <span class="fw-semibold text-dark"><?= htmlspecialchars($l['full_name'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <div class="small text-muted font-monospace">@<?= htmlspecialchars($l['username'], ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php else: ?>
                                        <span class="badge bg-light text-muted">System / Public</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge bg-primary-subtle text-primary font-monospace"><?= htmlspecialchars($l['action'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td class="small text-muted">
                                    <?= htmlspecialchars($l['entity_type'] ?? '—', ENT_QUOTES, 'UTF-8') ?> 
                                    <?= !empty($l['entity_id']) ? '#' . $l['entity_id'] : '' ?>
                                </td>
                                <td class="small"><?= htmlspecialchars($l['details'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="small font-monospace text-muted"><?= htmlspecialchars($l['ip_address'] ?? '127.0.0.1', ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
