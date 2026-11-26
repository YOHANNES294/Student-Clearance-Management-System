<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <h3 class="fw-bold text-primary mb-0">Clearance Request #<?= htmlspecialchars($req['request_number'], ENT_QUOTES, 'UTF-8') ?></h3>
            <span class="badge badge-status badge-status-<?= $req['status'] ?>">
                <?= str_replace('_', ' ', $req['status']) ?>
            </span>
        </div>
        <p class="text-muted small mb-0">
            <?= htmlspecialchars($req['clearance_type_name'], ENT_QUOTES, 'UTF-8') ?> &bull; 
            Submitted on <?= date('M d, Y H:i', strtotime($req['submitted_at'])) ?> &bull; 
            <?= htmlspecialchars($req['academic_year'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($req['semester'], ENT_QUOTES, 'UTF-8') ?>)
        </p>
    </div>

    <div class="d-flex gap-2">
        <?php if (!empty($req['receipt_id'])): ?>
            <a href="/clearance/receipt/<?= $req['receipt_id'] ?>" target="_blank" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-paperclip me-1"></i> View Attached Receipt
            </a>
        <?php endif; ?>

        <?php if ($req['status'] === 'COMPLETED'): ?>
            <a href="/clearance/certificate/<?= $req['id'] ?>" class="btn btn-success btn-sm fw-semibold">
                <i class="bi bi-award-fill me-1"></i> View Certificate
            </a>
        <?php endif; ?>
    </div>
</div>

<!-- Rejection Notice & Actions -->
<?php if ($req['status'] === 'REJECTED'): ?>
    <?php
    $rejectedStage = null;
    foreach ($approvals as $a) {
        if ($a['status'] === 'REJECTED') {
            $rejectedStage = $a;
            break;
        }
    }
    ?>
    <div class="card gc-card border-danger mb-4 shadow-sm">
        <div class="card-header bg-danger text-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0">
                <i class="bi bi-exclamation-octagon-fill me-2"></i>Action Required: Clearance Request Rejected
            </h5>
            <span class="badge bg-white text-danger font-monospace">Step <?= $rejectedStage['sequence_number'] ?? '?' ?> of 15</span>
        </div>
        <div class="card-body p-4">
            <h6 class="fw-bold text-danger">Rejection Details:</h6>
            <div class="p-3 bg-danger bg-opacity-10 rounded-3 mb-3 border border-danger-subtle">
                <div class="fw-semibold text-dark mb-1">
                    Rejecting Office: <strong><?= htmlspecialchars($rejectedStage['office_name'] ?? 'Authorized Office', ENT_QUOTES, 'UTF-8') ?></strong>
                    <?php if (!empty($rejectedStage['staff_name'])): ?>
                        <span class="text-muted small">(Signed by <?= htmlspecialchars($rejectedStage['staff_name'], ENT_QUOTES, 'UTF-8') ?>)</span>
                    <?php endif; ?>
                </div>
                <div class="text-danger fw-bold mt-2">
                    Reason: <?= nl2br(htmlspecialchars($rejectedStage['rejection_reason'] ?? 'Unspecified dues or documentation issue.', ENT_QUOTES, 'UTF-8')) ?>
                </div>
                <?php if (!empty($rejectedStage['decision_at'])): ?>
                    <small class="text-muted d-block mt-2">Decision Date: <?= date('M d, Y H:i', strtotime($rejectedStage['decision_at'])) ?></small>
                <?php endif; ?>
            </div>

            <p class="text-muted small">You may resolve the issue (e.g. return books, settle fee balance) and resubmit with updated documents, or file a formal appeal to the Registrar.</p>

            <div class="d-flex gap-2 mt-3">
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#resubmitModal">
                    <i class="bi bi-arrow-repeat me-1"></i> Resubmit for Review
                </button>
                <a href="/student/appeals/new/<?= $req['id'] ?>" class="btn btn-outline-danger">
                    <i class="bi bi-shield-exclamation me-1"></i> File Formal Appeal to Registrar
                </a>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- 15-Stage Interactive Progress Tracker -->
<div class="card gc-card mb-4 shadow-sm">
    <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
        <h5 class="fw-bold mb-0 text-primary">
            <i class="bi bi-diagram-3-fill me-2"></i>Mandatory 15-Office Clearance Sequence
        </h5>
        <span class="badge bg-light text-dark">
            Step <?= $req['current_office_sequence'] ?> of 15 Active
        </span>
    </div>
    <div class="card-body p-4">
        <div class="progress-tracker">
            <?php foreach ($approvals as $appr): ?>
                <div class="stage-pill status-<?= $appr['status'] ?>">
                    <div class="stage-number"><?= $appr['sequence_number'] ?></div>
                    <div class="flex-grow-1">
                        <div class="fw-bold text-truncate" style="max-width: 140px;" title="<?= htmlspecialchars($appr['office_name'], ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($appr['office_name'], ENT_QUOTES, 'UTF-8') ?>
                        </div>
                        <div class="small">
                            <?php if ($appr['status'] === 'APPROVED'): ?>
                                <span class="text-success fw-semibold"><i class="bi bi-check-circle"></i> Approved</span>
                                <div class="text-muted" style="font-size: 0.72rem;"><?= date('M d, H:i', strtotime($appr['decision_at'])) ?></div>
                            <?php elseif ($appr['status'] === 'PENDING'): ?>
                                <span class="text-primary fw-bold"><i class="bi bi-hourglass-split"></i> Awaiting Action</span>
                            <?php elseif ($appr['status'] === 'REJECTED'): ?>
                                <span class="text-danger fw-bold"><i class="bi bi-x-circle"></i> Rejected</span>
                            <?php else: ?>
                                <span class="text-muted"><i class="bi bi-lock"></i> Locked</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Clearance Details -->
    <div class="col-lg-5">
        <div class="card gc-card shadow-sm h-100">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="fw-bold mb-0 text-primary"><i class="bi bi-card-text me-2"></i>Application Details</h5>
            </div>
            <div class="card-body p-4">
                <div class="mb-3">
                    <label class="form-label text-muted small fw-semibold">Clearance Purpose</label>
                    <div class="p-3 bg-light rounded-3 small">
                        <?= nl2br(htmlspecialchars($req['reason'], ENT_QUOTES, 'UTF-8')) ?>
                    </div>
                </div>

                <ul class="list-unstyled mb-0 small">
                    <li class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Clearance Type:</span>
                        <strong><?= htmlspecialchars($req['clearance_type_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                    </li>
                    <li class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Academic Term:</span>
                        <span><?= htmlspecialchars($req['academic_year'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($req['semester'], ENT_QUOTES, 'UTF-8') ?>)</span>
                    </li>
                    <li class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Receipt Document:</span>
                        <?php if (!empty($req['receipt_id'])): ?>
                            <a href="/clearance/receipt/<?= $req['receipt_id'] ?>" target="_blank" class="fw-semibold text-primary">
                                <i class="bi bi-file-earmark-arrow-down me-1"></i> <?= htmlspecialchars($req['receipt_filename'], ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        <?php else: ?>
                            <span class="text-muted">None attached</span>
                        <?php endif; ?>
                    </li>
                    <li class="d-flex justify-content-between py-2">
                        <span class="text-muted">Submission Timestamp:</span>
                        <span><?= date('Y-m-d H:i:s', strtotime($req['submitted_at'])) ?></span>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Audit History Trail -->
    <div class="col-lg-7">
        <div class="card gc-card shadow-sm h-100">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="fw-bold mb-0 text-primary"><i class="bi bi-clock-history me-2"></i>Approval & Action Trail</h5>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <?php if (empty($history)): ?>
                        <div class="p-4 text-center text-muted">No actions recorded yet.</div>
                    <?php else: ?>
                        <?php foreach ($history as $h): ?>
                            <div class="list-group-item p-3 border-bottom">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge bg-<?= $h['action'] === 'APPROVED' ? 'success' : ($h['action'] === 'REJECTED' ? 'danger' : 'primary') ?>">
                                            <?= $h['action'] ?>
                                        </span>
                                        <strong class="text-dark small"><?= htmlspecialchars($h['office_name'] ?? 'System / Student', ENT_QUOTES, 'UTF-8') ?></strong>
                                    </div>
                                    <small class="text-muted"><?= date('M d, Y H:i:s', strtotime($h['created_at'])) ?></small>
                                </div>
                                <div class="small text-secondary mb-0"><?= htmlspecialchars($h['notes'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                                <?php if (!empty($h['staff_name'])): ?>
                                    <small class="text-muted" style="font-size: 0.72rem;">Officer: <?= htmlspecialchars($h['staff_name'], ENT_QUOTES, 'UTF-8') ?></small>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Resubmission Modal -->
<div class="modal fade" id="resubmitModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold">Resubmit Clearance Request</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="/clearance/resubmit/<?= $req['id'] ?>" method="POST" enctype="multipart/form-data">
                <?= \App\Helpers\Csrf::field() ?>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Correction Explanation <span class="text-danger">*</span></label>
                        <textarea name="explanation" class="form-control" rows="3" required placeholder="Explain how the rejection issue was rectified (e.g. Borrowed book returned to library; fee settled)"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Attach New Receipt / Supporting Document (Optional)</label>
                        <input type="file" name="new_receipt" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-4 fw-semibold">Confirm Resubmission</button>
                </div>
            </form>
        </div>
    </div>
</div>
