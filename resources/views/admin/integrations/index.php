<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h3 class="fw-bold text-primary mb-1">
            <i class="bi bi-hdd-network-fill me-2"></i>Institutional Systems Integration Console
        </h3>
        <p class="text-muted small mb-0">
            Authoritative source connections across Registrar SIS, HRMS, and all 15 Campus Office Management Systems
        </p>
    </div>
    <div class="d-flex gap-2">
        <form action="/admin/integrations/health" method="POST" class="m-0">
            <?= \App\Helpers\Csrf::field() ?>
            <button type="submit" class="btn btn-outline-primary d-flex align-items-center gap-1 shadow-sm">
                <i class="bi bi-activity"></i> Ping All Systems
            </button>
        </form>
    </div>
</div>

<!-- Metrics Overview -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card gc-card shadow-sm h-100">
            <div class="card-body p-3 d-flex align-items-center gap-3">
                <div class="bg-primary-subtle text-primary p-3 rounded-3">
                    <i class="bi bi-diagram-3-fill fs-3"></i>
                </div>
                <div>
                    <div class="text-muted small">Registered Sources</div>
                    <h4 class="fw-bold mb-0 text-dark"><?= $metrics['total_sources'] ?></h4>
                    <small class="text-success fw-semibold"><i class="bi bi-check-circle"></i> 100% Configured</small>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card gc-card shadow-sm h-100">
            <div class="card-body p-3 d-flex align-items-center gap-3">
                <div class="bg-success-subtle text-success p-3 rounded-3">
                    <i class="bi bi-shield-check fs-3"></i>
                </div>
                <div>
                    <div class="text-muted small">Operational Systems</div>
                    <h4 class="fw-bold mb-0 text-success"><?= $metrics['healthy_count'] ?> / <?= $metrics['total_sources'] ?></h4>
                    <small class="text-muted">Healthy status</small>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card gc-card shadow-sm h-100">
            <div class="card-body p-3 d-flex align-items-center gap-3">
                <div class="bg-info-subtle text-info p-3 rounded-3">
                    <i class="bi bi-arrow-repeat fs-3"></i>
                </div>
                <div>
                    <div class="text-muted small">Total Sync Events</div>
                    <h4 class="fw-bold mb-0 text-dark"><?= number_format($metrics['total_syncs']) ?></h4>
                    <small class="text-muted">Sync transactions</small>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card gc-card shadow-sm h-100">
            <div class="card-body p-3 d-flex align-items-center gap-3">
                <div class="bg-warning-subtle text-warning p-3 rounded-3">
                    <i class="bi bi-file-earmark-lock-fill fs-3"></i>
                </div>
                <div>
                    <div class="text-muted small">Verification Snapshots</div>
                    <h4 class="fw-bold mb-0 text-dark"><?= number_format($metrics['snapshots_count']) ?></h4>
                    <small class="text-muted">Stored audit records</small>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Sources Roster Table -->
<div class="card gc-card shadow-sm mb-4">
    <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
        <h5 class="fw-bold mb-0 text-primary">
            <i class="bi bi-cpu-fill me-2"></i>Institutional Data Connectors Roster
        </h5>
        <span class="badge bg-light text-dark border">Auto-Fail-Safe Enabled</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 80px;">Category</th>
                        <th>Source System Name</th>
                        <th>Target Office Stage</th>
                        <th>Integration Protocol</th>
                        <th>Status</th>
                        <th>Last Synchronization</th>
                        <th class="text-end" style="width: 120px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sources as $source): ?>
                        <tr>
                            <td>
                                <?php if ($source['category'] === 'REGISTRAR'): ?>
                                    <span class="badge bg-primary">REGISTRAR</span>
                                <?php elseif ($source['category'] === 'HR'): ?>
                                    <span class="badge bg-info text-dark">HRMS</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">OFFICE</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="fw-bold text-dark"><?= htmlspecialchars($source['name'], ENT_QUOTES, 'UTF-8') ?></div>
                                <code class="small text-muted"><?= htmlspecialchars($source['code'], ENT_QUOTES, 'UTF-8') ?></code>
                                <?php if (!empty($source['last_error_message'])): ?>
                                    <div class="text-danger small mt-1"><i class="bi bi-exclamation-circle me-1"></i><?= htmlspecialchars($source['last_error_message'], ENT_QUOTES, 'UTF-8') ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($source['office_name'])): ?>
                                    <div class="d-flex align-items-center gap-1">
                                        <span class="badge bg-dark rounded-circle px-2">#<?= $source['office_sequence'] ?></span>
                                        <span class="small fw-semibold"><?= htmlspecialchars($source['office_name'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted small">Campus Enterprise</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border font-monospace small">
                                    <?= htmlspecialchars($source['integration_type'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($source['status'] === 'HEALTHY'): ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle d-inline-flex align-items-center gap-1">
                                        <span class="spinner-grow spinner-grow-sm" role="status" style="width: 8px; height: 8px;"></span> HEALTHY
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                        <?= htmlspecialchars($source['status'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($source['last_sync_at'])): ?>
                                    <div class="small fw-semibold text-dark"><?= date('M d, Y H:i', strtotime($source['last_sync_at'])) ?></div>
                                    <small class="text-muted"><?= date('T') ?></small>
                                <?php else: ?>
                                    <span class="text-muted small">Initialized</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <form action="/admin/integrations/sync/<?= $source['id'] ?>" method="POST" class="m-0 d-inline">
                                    <?= \App\Helpers\Csrf::field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-primary" title="Test Live Connection">
                                        <i class="bi bi-play-fill"></i> Test
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Integration Sync Logs -->
<div class="card gc-card shadow-sm">
    <div class="card-header bg-white py-3 border-bottom">
        <h5 class="fw-bold mb-0 text-primary">
            <i class="bi bi-journal-code me-2"></i>Recent Integration Synchronizations & Audit Log
        </h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom mb-0 small">
                <thead>
                    <tr>
                        <th>Timestamp</th>
                        <th>Source System</th>
                        <th>Sync Type</th>
                        <th>Reference ID</th>
                        <th>Processed</th>
                        <th>Duration</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentSyncs)): ?>
                        <tr><td colspan="7" class="text-center py-4 text-muted">No synchronization records logged yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recentSyncs as $log): ?>
                            <tr>
                                <td><?= date('Y-m-d H:i:s', strtotime($log['created_at'])) ?></td>
                                <td class="fw-semibold"><?= htmlspecialchars($log['source_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($log['sync_type'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td class="font-monospace"><?= htmlspecialchars($log['reference_id'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= $log['records_processed'] ?> items</td>
                                <td><?= $log['duration_ms'] ?> ms</td>
                                <td>
                                    <span class="badge bg-<?= $log['status'] === 'SUCCESS' ? 'success' : 'danger' ?>">
                                        <?= htmlspecialchars($log['status'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
