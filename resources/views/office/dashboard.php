<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-primary fs-6 px-3 py-2 rounded-pill">Step <?= $office['sequence_number'] ?> of 15</span>
            <h3 class="fw-bold text-primary mb-0"><?= htmlspecialchars($office['office_name'], ENT_QUOTES, 'UTF-8') ?></h3>
        </div>
        <p class="text-muted small mb-0 mt-1">
            <?= htmlspecialchars($office['description'] ?? 'Clearance Signatory Portal', ENT_QUOTES, 'UTF-8') ?>
            <?php if (!empty($office['dept_name'])): ?>
                &bull; <span class="badge bg-info-subtle text-info border">Restricted to <?= htmlspecialchars($office['dept_name'], ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
        </p>
    </div>
    <a href="/office/requests" class="btn btn-primary">
        <i class="bi bi-inbox-fill me-1"></i> View Actionable Requests
    </a>
</div>

<!-- Metrics Row -->
<div class="row g-3 mb-4">
    <div class="col-sm-4">
        <div class="card gc-card gc-stat-card warning p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted small text-uppercase fw-bold">Awaiting Action</span>
                    <h3 class="fw-bold mb-0 mt-1 text-warning"><?= $pendingCount ?></h3>
                </div>
                <div class="bg-warning bg-opacity-10 text-warning p-3 rounded-circle">
                    <i class="bi bi-hourglass-split fs-4"></i>
                </div>
            </div>
            <a href="/office/requests" class="small text-decoration-none text-warning mt-2 d-inline-block">Process Now &rarr;</a>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="card gc-card gc-stat-card success p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted small text-uppercase fw-bold">Approved By This Office</span>
                    <h3 class="fw-bold mb-0 mt-1 text-success"><?= $approvedCount ?></h3>
                </div>
                <div class="bg-success bg-opacity-10 text-success p-3 rounded-circle">
                    <i class="bi bi-check-circle-fill fs-4"></i>
                </div>
            </div>
            <a href="/office/history" class="small text-decoration-none text-success mt-2 d-inline-block">View Approved &rarr;</a>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="card gc-card gc-stat-card danger p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted small text-uppercase fw-bold">Rejected By This Office</span>
                    <h3 class="fw-bold mb-0 mt-1 text-danger"><?= $rejectedCount ?></h3>
                </div>
                <div class="bg-danger bg-opacity-10 text-danger p-3 rounded-circle">
                    <i class="bi bi-x-circle-fill fs-4"></i>
                </div>
            </div>
            <a href="/office/history" class="small text-decoration-none text-danger mt-2 d-inline-block">Review Rejections &rarr;</a>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Actionable Requests Queue -->
    <div class="col-lg-7">
        <div class="card gc-card shadow-sm h-100">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-primary">
                    <i class="bi bi-inbox-fill me-2"></i>Requests Waiting For Your Decision
                </h5>
                <a href="/office/requests" class="btn btn-sm btn-outline-primary">View All (<?= $pendingCount ?>)</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-custom mb-0">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Department</th>
                                <th>Type</th>
                                <th>Queued Since</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($actionable)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-5">
                                        <i class="bi bi-check2-all fs-1 text-success d-block mb-2"></i>
                                        All caught up! No clearance requests are currently waiting for <?= htmlspecialchars($office['office_name'], ENT_QUOTES, 'UTF-8') ?>.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($actionable as $req): ?>
                                    <tr>
                                        <td>
                                            <span class="fw-bold text-dark"><?= htmlspecialchars($req['student_full_name'], ENT_QUOTES, 'UTF-8') ?></span>
                                            <div class="small text-muted font-monospace"><?= htmlspecialchars($req['student_id_code'], ENT_QUOTES, 'UTF-8') ?></div>
                                        </td>
                                        <td class="small"><?= htmlspecialchars($req['department_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><span class="badge bg-light text-dark"><?= htmlspecialchars($req['clearance_type_name'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                        <td class="small text-muted"><?= date('M d, H:i', strtotime($req['submitted_at'])) ?></td>
                                        <td class="text-end">
                                            <a href="/office/requests/<?= $req['id'] ?>" class="btn btn-sm btn-primary">
                                                Review & Sign
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Decisions -->
    <div class="col-lg-5">
        <div class="card gc-card shadow-sm h-100">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="fw-bold mb-0 text-primary">
                    <i class="bi bi-clock-history me-2"></i>Recent Office Decisions
                </h5>
            </div>
            <div class="card-body p-0">
                <?php if (empty($recentDecisions)): ?>
                    <p class="text-muted text-center py-5 mb-0">No past decisions recorded for this office yet.</p>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($recentDecisions as $d): ?>
                            <div class="list-group-item p-3 border-bottom">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-bold text-dark small"><?= htmlspecialchars($d['student_full_name'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="badge bg-<?= $d['status'] === 'APPROVED' ? 'success' : 'danger' ?>">
                                        <?= $d['status'] ?>
                                    </span>
                                </div>
                                <div class="small text-muted font-monospace">Req #<?= htmlspecialchars($d['request_number'], ENT_QUOTES, 'UTF-8') ?> &bull; <?= date('M d, Y H:i', strtotime($d['decision_at'])) ?></div>
                                <?php if (!empty($d['rejection_reason'])): ?>
                                    <div class="small text-danger mt-1">Reason: <?= htmlspecialchars($d['rejection_reason'], ENT_QUOTES, 'UTF-8') ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
