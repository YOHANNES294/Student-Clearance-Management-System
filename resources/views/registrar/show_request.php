<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <h3 class="fw-bold text-primary mb-0">Clearance Request #<?= htmlspecialchars($req['request_number'], ENT_QUOTES, 'UTF-8') ?></h3>
            <span class="badge badge-status badge-status-<?= $req['status'] ?>">
                <?= str_replace('_', ' ', $req['status']) ?>
            </span>
        </div>
        <p class="text-muted small mb-0">
            <?= htmlspecialchars($req['student_full_name'], ENT_QUOTES, 'UTF-8') ?> (ID: <span class="font-monospace fw-bold"><?= htmlspecialchars($req['student_id_code'], ENT_QUOTES, 'UTF-8') ?></span>) &bull; 
            <?= htmlspecialchars($req['department_name'], ENT_QUOTES, 'UTF-8') ?>
        </p>
    </div>
    <div class="d-flex gap-2">
        <?php if (!empty($certificate)): ?>
            <a href="/clearance/certificate/<?= $req['id'] ?>" class="btn btn-success fw-semibold">
                <i class="bi bi-award-fill me-1"></i> View Issued Certificate
            </a>
        <?php endif; ?>
        <a href="/registrar/requests" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back
        </a>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Student & Request Info -->
    <div class="col-lg-5">
        <div class="card gc-card shadow-sm h-100">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="fw-bold mb-0 text-primary"><i class="bi bi-info-circle me-2"></i>Clearance Dossier</h5>
            </div>
            <div class="card-body p-4">
                <ul class="list-unstyled mb-0 small">
                    <li class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Classification:</span>
                        <strong class="text-primary"><?= htmlspecialchars($req['clearance_type_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                    </li>
                    <li class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Academic Term:</span>
                        <span><?= htmlspecialchars($req['academic_year'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($req['semester'], ENT_QUOTES, 'UTF-8') ?>)</span>
                    </li>
                    <li class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Program & Year:</span>
                        <span><?= htmlspecialchars($req['program'], ENT_QUOTES, 'UTF-8') ?> (Year <?= $req['year_of_study'] ?>)</span>
                    </li>
                    <li class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Email / Phone:</span>
                        <span><?= htmlspecialchars($req['student_email'] ?? '—', ENT_QUOTES, 'UTF-8') ?> &bull; <?= htmlspecialchars($req['student_phone'] ?? '—', ENT_QUOTES, 'UTF-8') ?></span>
                    </li>
                    <li class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Payment Receipt:</span>
                        <?php if (!empty($req['receipt_id'])): ?>
                            <a href="/clearance/receipt/<?= $req['receipt_id'] ?>" target="_blank" class="fw-semibold text-primary">
                                <i class="bi bi-paperclip me-1"></i> <?= htmlspecialchars($req['receipt_filename'], ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        <?php else: ?>
                            <span class="text-muted">No slip attached</span>
                        <?php endif; ?>
                    </li>
                    <li class="d-flex justify-content-between py-2">
                        <span class="text-muted">Submitted Date:</span>
                        <span><?= date('Y-m-d H:i:s', strtotime($req['submitted_at'])) ?></span>
                    </li>
                </ul>

                <div class="mt-4">
                    <label class="form-label text-muted small fw-semibold">Clearance Statement / Reason</label>
                    <div class="p-3 bg-light rounded-3 small">
                        <?= nl2br(htmlspecialchars($req['reason'], ENT_QUOTES, 'UTF-8')) ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 15 Stages Breakdown -->
    <div class="col-lg-7">
        <div class="card gc-card shadow-sm h-100">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-primary"><i class="bi bi-diagram-3 me-2"></i>15-Stage Approval Hierarchy</h5>
                <span class="badge bg-light text-dark">Step <?= $req['current_office_sequence'] ?> of 15 Active</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive" style="max-height: 480px; overflow-y: auto;">
                    <table class="table table-custom mb-0">
                        <thead class="sticky-top bg-light">
                            <tr>
                                <th>Step</th>
                                <th>Office</th>
                                <th>Status</th>
                                <th>Signatory Staff</th>
                                <th>Timestamp</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($approvals as $a): ?>
                                <tr>
                                    <td><span class="badge bg-secondary"><?= $a['sequence_number'] ?></span></td>
                                    <td class="fw-semibold small"><?= htmlspecialchars($a['office_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <span class="badge bg-<?= $a['status'] === 'APPROVED' ? 'success' : ($a['status'] === 'REJECTED' ? 'danger' : ($a['status'] === 'PENDING' ? 'primary' : 'light text-muted')) ?>">
                                            <?= $a['status'] ?>
                                        </span>
                                    </td>
                                    <td class="small"><?= htmlspecialchars($a['staff_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="small text-muted"><?= !empty($a['decision_at']) ? date('M d, H:i', strtotime($a['decision_at'])) : '—' ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
