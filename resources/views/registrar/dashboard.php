<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-primary mb-1">Registrar Oversight Dashboard</h3>
        <p class="text-muted small mb-0">Institutional clearance metrics, office queues, and executive performance analytics</p>
    </div>
    <div class="d-flex gap-2">
        <a href="/registrar/reports" class="btn btn-outline-primary">
            <i class="bi bi-bar-chart me-1"></i> Analytics & Reports
        </a>
        <a href="/registrar/requests" class="btn btn-primary">
            <i class="bi bi-folder-fill me-1"></i> All Requests
        </a>
    </div>
</div>

<!-- Metrics Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-2">
        <div class="card gc-card gc-stat-card p-3">
            <span class="text-muted small text-uppercase fw-bold">Students</span>
            <h3 class="fw-bold mb-0 mt-1"><?= $metrics['total_students'] ?></h3>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="card gc-card gc-stat-card p-3">
            <span class="text-muted small text-uppercase fw-bold"><?= __('total_requests') ?></span>
            <h3 class="fw-bold mb-0 mt-1"><?= $metrics['total_requests'] ?></h3>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="card gc-card gc-stat-card warning p-3">
            <span class="text-muted small text-uppercase fw-bold"><?= __('status_in_progress') ?></span>
            <h3 class="fw-bold mb-0 mt-1 text-warning"><?= $metrics['in_progress'] ?></h3>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="card gc-card gc-stat-card success p-3">
            <span class="text-muted small text-uppercase fw-bold"><?= __('status_completed') ?></span>
            <h3 class="fw-bold mb-0 mt-1 text-success"><?= $metrics['completed'] ?></h3>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="card gc-card gc-stat-card danger p-3">
            <span class="text-muted small text-uppercase fw-bold"><?= __('status_rejected') ?></span>
            <h3 class="fw-bold mb-0 mt-1 text-danger"><?= $metrics['rejected'] ?></h3>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="card gc-card gc-stat-card p-3 border-danger">
            <span class="text-muted small text-uppercase fw-bold">Pending Appeals</span>
            <h3 class="fw-bold mb-0 mt-1 text-danger"><?= $metrics['pending_appeals'] ?></h3>
            <a href="/registrar/appeals" class="small text-decoration-none mt-1 d-block text-danger">Review &rarr;</a>
        </div>
    </div>
</div>

<!-- Slowest Office Warning Banner if present -->
<?php if ($slowestOffice && !empty($slowestOffice['avg_seconds'])): ?>
    <div class="alert alert-warning d-flex align-items-center justify-content-between p-3 mb-4 rounded-3 shadow-sm">
        <div class="d-flex align-items-center gap-3">
            <i class="bi bi-clock-history fs-2 text-warning"></i>
            <div>
                <h6 class="fw-bold mb-0 text-dark">Bottleneck Detected: Slowest Office Signatory</h6>
                <div class="small text-secondary">
                    <strong>Step <?= $slowestOffice['sequence_number'] ?>: <?= htmlspecialchars($slowestOffice['office_name'], ENT_QUOTES, 'UTF-8') ?></strong> 
                    averages approx. <strong><?= round($slowestOffice['avg_seconds'] / 60, 1) ?> minutes</strong> per decision over <?= $slowestOffice['total_handled'] ?> handled clearances.
                </div>
            </div>
        </div>
        <a href="/registrar/reports" class="btn btn-sm btn-outline-dark">Detailed Office Breakdown</a>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- Recent Clearance Activity -->
    <div class="col-lg-8">
        <div class="card gc-card shadow-sm h-100">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-primary"><i class="bi bi-activity me-2"></i>Live Clearance Pipeline</h5>
                <a href="/registrar/requests" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-custom mb-0">
                        <thead>
                            <tr>
                                <th>Request #</th>
                                <th>Student Name & ID</th>
                                <th>Type</th>
                                <th>Current Stage</th>
                                <th>Status</th>
                                <th class="text-end">Inspect</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentRequests)): ?>
                                <tr><td colspan="6" class="text-center text-muted py-4">No clearance requests submitted yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($recentRequests as $r): ?>
                                    <tr>
                                        <td><span class="font-monospace fw-bold text-primary">#<?= $r['request_number'] ?></span></td>
                                        <td>
                                            <div class="fw-bold text-dark"><?= htmlspecialchars($r['student_full_name'], ENT_QUOTES, 'UTF-8') ?></div>
                                            <small class="font-monospace text-muted"><?= htmlspecialchars($r['student_id_code'], ENT_QUOTES, 'UTF-8') ?></small>
                                        </td>
                                        <td><span class="badge bg-light text-dark"><?= htmlspecialchars($r['clearance_type_name'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                        <td>
                                            <span class="badge bg-secondary-subtle text-dark">
                                                Step <?= $r['current_office_sequence'] ?>: <?= htmlspecialchars($r['current_office_name'], ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        </td>
                                        <td><span class="badge badge-status badge-status-<?= $r['status'] ?>"><?= str_replace('_', ' ', $r['status']) ?></span></td>
                                        <td class="text-end">
                                            <a href="/registrar/requests/<?= $r['id'] ?>" class="btn btn-sm btn-outline-primary">Details</a>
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

    <!-- Chart / Distribution Summary -->
    <div class="col-lg-4">
        <div class="card gc-card shadow-sm h-100">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="fw-bold mb-0 text-primary"><i class="bi bi-pie-chart-fill me-2"></i>Clearance Classifications</h5>
            </div>
            <div class="card-body p-4">
                <canvas id="typeChart" width="100%" height="220"></canvas>

                <hr class="my-4">

                <div class="list-group list-group-flush small">
                    <?php foreach ($byType as $t): ?>
                        <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-2">
                            <span><?= htmlspecialchars($t['name'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="badge bg-primary rounded-pill"><?= $t['total'] ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const ctx = document.getElementById('typeChart').getContext('2d');
    const labels = <?= json_encode(array_column($byType, 'name')) ?>;
    const data = <?= json_encode(array_map('intval', array_column($byType, 'total'))) ?>;

    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: labels,
            datasets: [{
                data: data,
                backgroundColor: ['#1e3a8a', '#0284c7', '#059669', '#d97706'],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { position: 'bottom' }
            }
        }
    });
});
</script>
