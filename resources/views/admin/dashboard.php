<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-primary mb-1">Administrator Dashboard</h3>
        <p class="text-muted small mb-0">System health, user accounts, and infrastructure activity</p>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card gc-card gc-stat-card p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted small text-uppercase fw-bold">Total Accounts</span>
                    <h3 class="fw-bold mb-0 mt-1"><?= $metrics['total_users'] ?></h3>
                </div>
                <div class="bg-primary bg-opacity-10 text-primary p-3 rounded-circle">
                    <i class="bi bi-people-fill fs-4"></i>
                </div>
            </div>
            <a href="/admin/users" class="small text-decoration-none mt-2 d-inline-block">Manage Users &rarr;</a>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card gc-card gc-stat-card success p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted small text-uppercase fw-bold">Registered Students</span>
                    <h3 class="fw-bold mb-0 mt-1"><?= $metrics['total_students'] ?></h3>
                </div>
                <div class="bg-success bg-opacity-10 text-success p-3 rounded-circle">
                    <i class="bi bi-mortarboard-fill fs-4"></i>
                </div>
            </div>
            <a href="/registrar/students" class="small text-decoration-none text-success mt-2 d-inline-block">View Students &rarr;</a>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card gc-card gc-stat-card warning p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted small text-uppercase fw-bold">Clearance Staff</span>
                    <h3 class="fw-bold mb-0 mt-1"><?= $metrics['total_staff'] ?></h3>
                </div>
                <div class="bg-warning bg-opacity-10 text-warning p-3 rounded-circle">
                    <i class="bi bi-building fs-4"></i>
                </div>
            </div>
            <a href="/admin/offices" class="small text-decoration-none text-warning mt-2 d-inline-block">Office Assignments &rarr;</a>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card gc-card gc-stat-card danger p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted small text-uppercase fw-bold">Pending Resets</span>
                    <h3 class="fw-bold mb-0 mt-1"><?= $metrics['pending_resets'] ?></h3>
                </div>
                <div class="bg-danger bg-opacity-10 text-danger p-3 rounded-circle">
                    <i class="bi bi-key-fill fs-4"></i>
                </div>
            </div>
            <a href="/admin/password-resets" class="small text-decoration-none text-danger mt-2 d-inline-block">Review Requests &rarr;</a>
        </div>
    </div>
</div>

<!-- Institutional Integrations Quick Access Banner -->
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card gc-card shadow-sm border-start border-primary border-4 p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-primary-subtle text-primary p-3 rounded-3">
                        <i class="bi bi-hdd-network fs-3"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-1">Institutional Systems Integration</h6>
                        <small class="text-muted">17 Connected Sources (SIS, HRMS, and 15 Office Connectors)</small>
                    </div>
                </div>
                <a href="/admin/integrations" class="btn btn-sm btn-primary">
                    Manage Integrations &rarr;
                </a>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card gc-card shadow-sm border-start border-info border-4 p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-info-subtle text-info p-3 rounded-3">
                        <i class="bi bi-person-badge fs-3"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-1">HR Employee Directory & Sync</h6>
                        <small class="text-muted">Authoritative staff sync, transfer detection & suspensions</small>
                    </div>
                </div>
                <a href="/admin/employees" class="btn btn-sm btn-info text-white">
                    HR Employees &rarr;
                </a>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card gc-card shadow-sm">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-primary"><i class="bi bi-journal-text me-2"></i>Recent System Activity</h5>
                <a href="/admin/audit-logs" class="btn btn-sm btn-outline-primary">Full Audit Log</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-custom mb-0">
                        <thead>
                            <tr>
                                <th>Timestamp</th>
                                <th>User</th>
                                <th>Action</th>
                                <th>Details</th>
                                <th>IP Address</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentLogs)): ?>
                                <tr><td colspan="5" class="text-center text-muted py-4">No recent activity logs.</td></tr>
                            <?php else: ?>
                                <?php foreach ($recentLogs as $log): ?>
                                    <tr>
                                        <td class="small text-muted"><?= date('M d, H:i:s', strtotime($log['created_at'])) ?></td>
                                        <td>
                                            <span class="fw-semibold"><?= htmlspecialchars($log['full_name'] ?: ($log['username'] ?: 'System'), ENT_QUOTES, 'UTF-8') ?></span>
                                        </td>
                                        <td><span class="badge bg-light text-dark font-monospace"><?= htmlspecialchars($log['action'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                        <td class="small text-truncate" style="max-width: 220px;"><?= htmlspecialchars($log['details'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="small text-muted font-monospace"><?= htmlspecialchars($log['ip_address'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card gc-card shadow-sm">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="fw-bold mb-0 text-primary"><i class="bi bi-diagram-3 me-2"></i>15 Clearance Offices</h5>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush" style="max-height: 480px; overflow-y: auto;">
                    <?php foreach ($offices as $o): ?>
                        <div class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-primary rounded-pill"><?= $o['sequence_number'] ?></span>
                                <span class="fw-medium small"><?= htmlspecialchars($o['name'], ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <span class="badge bg-success-subtle text-success small">Active</span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>
