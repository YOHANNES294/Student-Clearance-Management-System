<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-primary mb-1">Student Clearance Portal</h3>
        <p class="text-muted small mb-0">Welcome, <?= htmlspecialchars($student['full_name'] ?? '', ENT_QUOTES, 'UTF-8') ?> (ID: <span class="font-monospace fw-bold text-dark"><?= htmlspecialchars($student['student_id_code'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>)</p>
    </div>
    <?php if (!$activeRequest): ?>
        <a href="/clearance/new" class="btn btn-primary">
            <i class="bi bi-plus-circle me-1"></i> <?= __('new_request') ?>
        </a>
    <?php else: ?>
        <a href="/clearance/track/<?= $activeRequest['id'] ?>" class="btn btn-warning text-dark fw-semibold">
            <i class="bi bi-diagram-3-fill me-1"></i> Track Active Request
        </a>
    <?php endif; ?>
</div>

<!-- Active Request Banner -->
<?php if ($activeRequest): ?>
    <div class="card gc-card mb-4 border-primary shadow-sm">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <span class="badge badge-status badge-status-<?= $activeRequest['status'] ?> mb-2">
                        <?= str_replace('_', ' ', $activeRequest['status']) ?>
                    </span>
                    <h4 class="fw-bold text-dark mb-1">
                        <?= htmlspecialchars($activeRequest['clearance_type_name'], ENT_QUOTES, 'UTF-8') ?>
                        <small class="text-muted font-monospace">(#<?= $activeRequest['request_number'] ?>)</small>
                    </h4>
                    <p class="text-secondary small mb-0">
                        <i class="bi bi-geo-alt-fill text-danger me-1"></i> Current Action Office: 
                        <strong class="text-dark">Step <?= $activeRequest['current_office_sequence'] ?>: <?= htmlspecialchars($activeRequest['current_office_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                    </p>
                </div>
                <div>
                    <a href="/clearance/track/<?= $activeRequest['id'] ?>" class="btn btn-primary px-4 fw-semibold">
                        <i class="bi bi-eye me-1"></i> View 15-Stage Status
                    </a>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Stats Row -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card gc-card gc-stat-card p-3">
            <span class="text-muted small text-uppercase fw-bold"><?= __('total_requests') ?></span>
            <h3 class="fw-bold mb-0 mt-1"><?= $metrics['total_requests'] ?></h3>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card gc-card gc-stat-card warning p-3">
            <span class="text-muted small text-uppercase fw-bold"><?= __('active_requests') ?></span>
            <h3 class="fw-bold mb-0 mt-1"><?= $metrics['active_requests'] ?></h3>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card gc-card gc-stat-card success p-3">
            <span class="text-muted small text-uppercase fw-bold"><?= __('completed_requests') ?></span>
            <h3 class="fw-bold mb-0 mt-1"><?= $metrics['completed_requests'] ?></h3>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card gc-card gc-stat-card danger p-3">
            <span class="text-muted small text-uppercase fw-bold"><?= __('rejected_requests') ?></span>
            <h3 class="fw-bold mb-0 mt-1"><?= $metrics['rejected_requests'] ?></h3>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Recent Requests -->
    <div class="col-lg-8">
        <div class="card gc-card shadow-sm h-100">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-primary"><i class="bi bi-clock-history me-2"></i>My Clearance History</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-custom mb-0">
                        <thead>
                            <tr>
                                <th>Request #</th>
                                <th>Clearance Type</th>
                                <th>Academic Period</th>
                                <th>Current Stage</th>
                                <th>Status</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($requests)): ?>
                                <tr><td colspan="6" class="text-center text-muted py-4">You have not submitted any clearance requests yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($requests as $r): ?>
                                    <tr>
                                        <td><span class="font-monospace fw-bold text-primary">#<?= $r['request_number'] ?></span></td>
                                        <td class="fw-medium"><?= htmlspecialchars($r['clearance_type_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="small text-muted"><?= htmlspecialchars($r['academic_year'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($r['semester'], ENT_QUOTES, 'UTF-8') ?>)</td>
                                        <td><span class="badge bg-light text-dark">Step <?= $r['current_office_sequence'] ?> of 15</span></td>
                                        <td><span class="badge badge-status badge-status-<?= $r['status'] ?>"><?= str_replace('_', ' ', $r['status']) ?></span></td>
                                        <td class="text-end">
                                            <a href="/clearance/track/<?= $r['id'] ?>" class="btn btn-sm btn-outline-primary">Track</a>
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

    <!-- Student Profile & Certificates -->
    <div class="col-lg-4">
        <div class="card gc-card shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="fw-bold mb-0 text-primary"><i class="bi bi-mortarboard me-2"></i>Academic Profile</h5>
            </div>
            <div class="card-body p-3">
                <ul class="list-unstyled mb-0 small">
                    <li class="d-flex justify-content-between py-1 border-bottom">
                        <span class="text-muted">Student ID:</span>
                        <strong class="font-monospace"><?= htmlspecialchars($student['student_id_code'], ENT_QUOTES, 'UTF-8') ?></strong>
                    </li>
                    <li class="d-flex justify-content-between py-1 border-bottom">
                        <span class="text-muted">Department:</span>
                        <strong><?= htmlspecialchars($student['department_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                    </li>
                    <li class="d-flex justify-content-between py-1 border-bottom">
                        <span class="text-muted">Program:</span>
                        <span><?= htmlspecialchars($student['program'], ENT_QUOTES, 'UTF-8') ?></span>
                    </li>
                    <li class="d-flex justify-content-between py-1 border-bottom">
                        <span class="text-muted">Year of Study:</span>
                        <span>Year <?= $student['year_of_study'] ?></span>
                    </li>
                    <li class="d-flex justify-content-between py-1">
                        <span class="text-muted">Admission Year:</span>
                        <span><?= $student['admission_year'] ?></span>
                    </li>
                </ul>
            </div>
        </div>

        <div class="card gc-card shadow-sm">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-success"><i class="bi bi-award-fill me-2"></i>My Certificates</h5>
                <a href="/student/certificates" class="small text-decoration-none">View All</a>
            </div>
            <div class="card-body p-3">
                <?php if (empty($certificates)): ?>
                    <p class="text-muted small mb-0 text-center py-2">No certificates issued yet. Certificates become downloadable once all 15 offices sign.</p>
                <?php else: ?>
                    <?php foreach ($certificates as $cert): ?>
                        <div class="p-2 border rounded-3 bg-light mb-2">
                            <div class="fw-bold small text-primary"><?= htmlspecialchars($cert['certificate_number'], ENT_QUOTES, 'UTF-8') ?></div>
                            <small class="text-muted d-block"><?= htmlspecialchars($cert['clearance_type_name'], ENT_QUOTES, 'UTF-8') ?> &bull; <?= date('M d, Y', strtotime($cert['issued_at'])) ?></small>
                            <a href="/clearance/certificate/<?= $cert['clearance_request_id'] ?>" class="btn btn-sm btn-success mt-2 w-100">
                                <i class="bi bi-printer me-1"></i> View / Print Certificate
                            </a>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
