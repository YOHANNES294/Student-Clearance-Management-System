<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-primary mb-1">Student Appeals Oversight</h3>
        <p class="text-muted small mb-0">Executive Registrar review of student clearance rejection appeals</p>
    </div>
</div>

<!-- Filters -->
<div class="card gc-card mb-4 p-3 shadow-sm">
    <form action="/registrar/appeals" method="GET" class="row g-2 align-items-center">
        <div class="col-md-4">
            <select name="status" class="form-select">
                <option value="">-- All Appeal Statuses --</option>
                <option value="SUBMITTED" <?= $statusFilter === 'SUBMITTED' ? 'selected' : '' ?>>Pending Review</option>
                <option value="APPROVED" <?= $statusFilter === 'APPROVED' ? 'selected' : '' ?>>Appeal Approved</option>
                <option value="REJECTED" <?= $statusFilter === 'REJECTED' ? 'selected' : '' ?>>Appeal Rejected</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1">Filter</button>
            <a href="/registrar/appeals" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>
</div>

<!-- Appeals Table -->
<div class="card gc-card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom mb-0">
                <thead>
                    <tr>
                        <th>Appeal #</th>
                        <th>Student Name & ID</th>
                        <th>Department</th>
                        <th>Rejected Office</th>
                        <th>Original Rejection</th>
                        <th>Student Appeal Statement</th>
                        <th>Status</th>
                        <th class="text-end">Registrar Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($appeals)): ?>
                        <tr><td colspan="8" class="text-center text-muted py-5">No appeals found matching criteria.</td></tr>
                    <?php else: ?>
                        <?php foreach ($appeals as $a): ?>
                            <tr>
                                <td><span class="font-monospace fw-bold text-primary">#<?= $a['id'] ?></span></td>
                                <td>
                                    <div class="fw-bold text-dark"><?= htmlspecialchars($a['student_full_name'], ENT_QUOTES, 'UTF-8') ?></div>
                                    <div class="small font-monospace text-muted"><?= htmlspecialchars($a['student_id_code'], ENT_QUOTES, 'UTF-8') ?></div>
                                </td>
                                <td class="small"><?= htmlspecialchars($a['department_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <span class="badge bg-secondary">Step <?= $a['office_seq'] ?></span>
                                    <div class="small fw-semibold"><?= htmlspecialchars($a['rejected_office_name'], ENT_QUOTES, 'UTF-8') ?></div>
                                </td>
                                <td class="small text-danger fw-semibold" style="max-width: 180px;">
                                    <?= htmlspecialchars($a['original_rejection_reason'] ?? '—', ENT_QUOTES, 'UTF-8') ?>
                                </td>
                                <td class="small" style="max-width: 200px;">
                                    <?= htmlspecialchars($a['student_reason'], ENT_QUOTES, 'UTF-8') ?>
                                    <?php if (!empty($a['supporting_attachment'])): ?>
                                        <div class="mt-1">
                                            <span class="badge bg-info-subtle text-info"><i class="bi bi-paperclip"></i> Attachment Provided</span>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($a['status'] === 'SUBMITTED' || $a['status'] === 'UNDER_REVIEW'): ?>
                                        <span class="badge bg-warning text-dark">Pending Decision</span>
                                    <?php elseif ($a['status'] === 'APPROVED'): ?>
                                        <span class="badge bg-success">Approved</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Rejected</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <?php if ($a['status'] === 'SUBMITTED' || $a['status'] === 'UNDER_REVIEW'): ?>
                                        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#decideModal<?= $a['id'] ?>">
                                            <i class="bi bi-pencil-square me-1"></i> Decide Appeal
                                        </button>

                                        <!-- Decide Modal -->
                                        <div class="modal fade text-start" id="decideModal<?= $a['id'] ?>" tabindex="-1">
                                            <div class="modal-dialog modal-lg">
                                                <div class="modal-content">
                                                    <div class="modal-header bg-primary text-white">
                                                        <h5 class="modal-title fw-bold">Registrar Decision on Appeal #<?= $a['id'] ?></h5>
                                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <form action="/registrar/appeals/<?= $a['id'] ?>/decide" method="POST">
                                                        <?= \App\Helpers\Csrf::field() ?>
                                                        <div class="modal-body p-4">
                                                            <div class="p-3 bg-light rounded-3 mb-3 border">
                                                                <div class="row g-2 small">
                                                                    <div class="col-sm-6">
                                                                        <span class="text-muted">Student:</span> <strong><?= htmlspecialchars($a['student_full_name'], ENT_QUOTES, 'UTF-8') ?> (<?= $a['student_id_code'] ?>)</strong>
                                                                    </div>
                                                                    <div class="col-sm-6">
                                                                        <span class="text-muted">Rejected At:</span> <strong><?= htmlspecialchars($a['rejected_office_name'], ENT_QUOTES, 'UTF-8') ?> (Step <?= $a['office_seq'] ?>)</strong>
                                                                    </div>
                                                                </div>
                                                                <div class="mt-2 text-danger small">
                                                                    <strong>Office Rejection Reason:</strong> <?= htmlspecialchars($a['original_rejection_reason'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                                                </div>
                                                                <div class="mt-2 small text-dark">
                                                                    <strong>Student Appeal Statement:</strong> <?= htmlspecialchars($a['student_reason'], ENT_QUOTES, 'UTF-8') ?>
                                                                </div>
                                                            </div>

                                                            <div class="mb-3">
                                                                <label class="form-label fw-semibold small">Registrar Verdict <span class="text-danger">*</span></label>
                                                                <div class="d-flex gap-4 p-2 border rounded-3 bg-white">
                                                                    <div class="form-check">
                                                                        <input class="form-check-input" type="radio" name="action" id="verdictApprove<?= $a['id'] ?>" value="approve" checked>
                                                                        <label class="form-check-label fw-bold text-success" for="verdictApprove<?= $a['id'] ?>">
                                                                            <i class="bi bi-check-circle me-1"></i> Grant Appeal (Reopen Step <?= $a['office_seq'] ?>)
                                                                        </label>
                                                                    </div>
                                                                    <div class="form-check">
                                                                        <input class="form-check-input" type="radio" name="action" id="verdictReject<?= $a['id'] ?>" value="reject">
                                                                        <label class="form-check-label fw-bold text-danger" for="verdictReject<?= $a['id'] ?>">
                                                                            <i class="bi bi-x-circle me-1"></i> Uphold Rejection
                                                                        </label>
                                                                    </div>
                                                                </div>
                                                                <div class="form-text small">Granting an appeal reopens the rejected office stage for reconsideration; it does not automatically complete the clearance.</div>
                                                            </div>

                                                            <div class="mb-3">
                                                                <label class="form-label fw-semibold small">Mandatory Decision Notes / Instructions <span class="text-danger">*</span></label>
                                                                <textarea name="decision_notes" class="form-control" rows="3" required placeholder="State justification for approving or dismissing the student's appeal..."></textarea>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer bg-light">
                                                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                            <button type="submit" class="btn btn-primary btn-sm px-4 fw-semibold">Submit Registrar Decision</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <div class="small">
                                            <span class="text-muted d-block"><?= htmlspecialchars($a['registrar_decision_notes'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                                            <span class="badge bg-light text-dark"><?= htmlspecialchars($a['registrar_name'] ?? 'Registrar', ENT_QUOTES, 'UTF-8') ?></span>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
