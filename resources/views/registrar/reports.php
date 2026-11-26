<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-primary mb-1"><?= __('reports') ?></h3>
        <p class="text-muted small mb-0">Quantitative clearance processing metrics, bottlenecks, and institutional analytics</p>
    </div>
    <a href="/registrar/reports/export-csv?start_date=<?= urlencode($startDate) ?>&end_date=<?= urlencode($endDate) ?>" class="btn btn-outline-success fw-semibold">
        <i class="bi bi-file-earmark-spreadsheet me-1"></i> <?= __('export_csv') ?>
    </a>
</div>

<!-- Date Filter Form -->
<div class="card gc-card mb-4 p-3 shadow-sm">
    <form action="/registrar/reports" method="GET" class="row g-2 align-items-center">
        <div class="col-md-4">
            <div class="input-group">
                <span class="input-group-text bg-light small fw-semibold">From</span>
                <input type="date" name="start_date" class="form-control" value="<?= htmlspecialchars($startDate, ENT_QUOTES, 'UTF-8') ?>">
            </div>
        </div>
        <div class="col-md-4">
            <div class="input-group">
                <span class="input-group-text bg-light small fw-semibold">To</span>
                <input type="date" name="end_date" class="form-control" value="<?= htmlspecialchars($endDate, ENT_QUOTES, 'UTF-8') ?>">
            </div>
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1"><i class="bi bi-funnel me-1"></i> Apply Filter</button>
            <a href="/registrar/reports" class="btn btn-outline-secondary">Current Year</a>
        </div>
    </form>
</div>

<!-- KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card gc-card gc-stat-card p-3">
            <span class="text-muted small text-uppercase fw-bold"><?= __('total_requests') ?></span>
            <h3 class="fw-bold mb-0 mt-1"><?= $totalSubmitted ?></h3>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card gc-card gc-stat-card success p-3">
            <span class="text-muted small text-uppercase fw-bold"><?= __('status_completed') ?></span>
            <h3 class="fw-bold mb-0 mt-1 text-success"><?= $totalCompleted ?></h3>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card gc-card gc-stat-card danger p-3">
            <span class="text-muted small text-uppercase fw-bold"><?= __('status_rejected') ?></span>
            <h3 class="fw-bold mb-0 mt-1 text-danger"><?= $totalRejected ?></h3>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card gc-card gc-stat-card warning p-3">
            <span class="text-muted small text-uppercase fw-bold"><?= __('average_time') ?></span>
            <h3 class="fw-bold mb-0 mt-1 text-primary"><?= $avgClearanceHours ?> <small class="text-muted fs-6">hours</small></h3>
        </div>
    </div>
</div>

<!-- Slowest Office Highlight -->
<?php if ($slowest): ?>
    <div class="card gc-card border-warning mb-4 shadow-sm">
        <div class="card-body p-4 d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div>
                <span class="badge bg-warning text-dark mb-2">Highest Latency Detected</span>
                <h4 class="fw-bold text-dark mb-1">
                    Step <?= $slowest['sequence_number'] ?>: <?= htmlspecialchars($slowest['office_name'], ENT_QUOTES, 'UTF-8') ?>
                </h4>
                <p class="text-secondary small mb-0">
                    Average Decision Processing Latency: <strong><?= $slowest['avg_minutes'] ?> minutes</strong> 
                    across <?= $slowest['processed_count'] ?> processed clearances.
                </p>
            </div>
            <div class="p-3 bg-light rounded-3 text-center border">
                <span class="text-muted small d-block">Bottleneck Latency</span>
                <h4 class="fw-bold text-warning mb-0"><?= $slowest['avg_minutes'] ?> min</h4>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- 15 Offices Performance Table -->
<div class="card gc-card shadow-sm mb-4">
    <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
        <h5 class="fw-bold mb-0 text-primary">
            <i class="bi bi-speedometer2 me-2"></i>Performance per Clearance Office (1 to 15)
        </h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom mb-0">
                <thead>
                    <tr>
                        <th style="width: 70px;">Step #</th>
                        <th>Office Name</th>
                        <th>Total Decided</th>
                        <th>Approved</th>
                        <th>Rejected</th>
                        <th>Avg Response Latency</th>
                        <th>Efficiency Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($officePerformance as $op): ?>
                        <tr>
                            <td><span class="badge bg-secondary"><?= $op['sequence_number'] ?></span></td>
                            <td class="fw-bold text-dark"><?= htmlspecialchars($op['office_name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= $op['processed_count'] ?></td>
                            <td><span class="badge bg-success-subtle text-success"><?= $op['approved_count'] ?></span></td>
                            <td><span class="badge bg-danger-subtle text-danger"><?= $op['rejected_count'] ?></span></td>
                            <td>
                                <?php if ($op['processed_count'] > 0 && $op['avg_minutes'] !== null): ?>
                                    <strong class="font-monospace"><?= $op['avg_minutes'] ?></strong> min
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($op['processed_count'] == 0): ?>
                                    <span class="badge bg-light text-muted">No Decisions</span>
                                <?php elseif ($op['avg_minutes'] < 60): ?>
                                    <span class="badge bg-success">Optimal (&lt; 1 hr)</span>
                                <?php elseif ($op['avg_minutes'] < 240): ?>
                                    <span class="badge bg-warning text-dark">Moderate</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Bottleneck</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- By Clearance Type -->
    <div class="col-lg-6">
        <div class="card gc-card shadow-sm h-100">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="fw-bold mb-0 text-primary"><i class="bi bi-tag-fill me-2"></i>Requests by Clearance Type</h5>
            </div>
            <div class="card-body p-4">
                <ul class="list-group list-group-flush mb-0">
                    <?php foreach ($byType as $bt): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-3">
                            <span class="fw-semibold"><?= htmlspecialchars($bt['name'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="badge bg-primary rounded-pill fs-6"><?= $bt['total'] ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>

    <!-- By Department -->
    <div class="col-lg-6">
        <div class="card gc-card shadow-sm h-100">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="fw-bold mb-0 text-primary"><i class="bi bi-buildings-fill me-2"></i>Requests by Academic Department</h5>
            </div>
            <div class="card-body p-4">
                <ul class="list-group list-group-flush mb-0">
                    <?php foreach ($byDept as $bd): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-3">
                            <span class="fw-semibold"><?= htmlspecialchars($bd['department_name'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="badge bg-secondary rounded-pill fs-6"><?= $bd['total'] ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</div>
