<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <h3 class="fw-bold text-primary mb-0">Review Clearance Request #<?= htmlspecialchars($req['request_number'], ENT_QUOTES, 'UTF-8') ?></h3>
            <span class="badge badge-status badge-status-<?= $req['status'] ?>">
                <?= str_replace('_', ' ', $req['status']) ?>
            </span>
        </div>
        <p class="text-muted small mb-0">
            Signatory Office: <strong>Step <?= $office['sequence_number'] ?>: <?= htmlspecialchars($office['office_name'], ENT_QUOTES, 'UTF-8') ?></strong>
        </p>
    </div>
    <a href="/office/requests" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Back to Requests
    </a>
</div>

<!-- If already acted upon by this office -->
<?php if ($myApproval && in_array($myApproval['status'], ['APPROVED', 'REJECTED'], true)): ?>
    <div class="alert alert-<?= $myApproval['status'] === 'APPROVED' ? 'success' : 'danger' ?> d-flex align-items-center gap-2 mb-4">
        <i class="bi <?= $myApproval['status'] === 'APPROVED' ? 'bi-check-circle-fill' : 'bi-x-circle-fill' ?> fs-4"></i>
        <div>
            Your office has already <strong><?= $myApproval['status'] ?></strong> this request on <?= date('M d, Y H:i', strtotime($myApproval['decision_at'])) ?>.
            <?php if (!empty($myApproval['rejection_reason'])): ?>
                <div class="mt-1">Reason: <strong><?= htmlspecialchars($myApproval['rejection_reason'], ENT_QUOTES, 'UTF-8') ?></strong></div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<!-- Out of sequence warning if trying to approve early -->
<?php if (!$isMyTurn && (!$myApproval || $myApproval['status'] === 'LOCKED')): ?>
    <div class="alert alert-warning d-flex align-items-center gap-2 mb-4">
        <i class="bi bi-shield-lock-fill fs-4 text-warning"></i>
        <div>
            <strong>Sequence Enforced:</strong> This clearance request is currently at <strong>Step <?= $req['current_office_sequence'] ?></strong>. Preceding offices must review and approve before this step unlocks for your office.
        </div>
    </div>
<?php endif; ?>

<div class="row g-4 mb-4">
    <!-- Student Information & Attached Receipt -->
    <div class="col-lg-6">
        <div class="card gc-card shadow-sm h-100">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="fw-bold mb-0 text-primary"><i class="bi bi-person-lines-fill me-2"></i>Student Information</h5>
            </div>
            <div class="card-body p-4">
                <div class="d-flex align-items-center gap-3 mb-4 p-3 bg-light rounded-3">
                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="bi bi-person-fill fs-4"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-0"><?= htmlspecialchars($req['student_full_name'], ENT_QUOTES, 'UTF-8') ?></h5>
                        <div class="font-monospace text-primary fw-semibold"><?= htmlspecialchars($req['student_id_code'], ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                </div>

                <ul class="list-unstyled mb-0 small">
                    <li class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Academic Department:</span>
                        <strong><?= htmlspecialchars($req['department_name'], ENT_QUOTES, 'UTF-8') ?> (<?= $req['department_code'] ?>)</strong>
                    </li>
                    <li class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Clearance Type:</span>
                        <strong class="text-primary"><?= htmlspecialchars($req['clearance_type_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                    </li>
                    <li class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Program & Year:</span>
                        <span><?= htmlspecialchars($req['program'], ENT_QUOTES, 'UTF-8') ?> &bull; Year <?= $req['year_of_study'] ?></span>
                    </li>
                    <li class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Student Contact:</span>
                        <span><?= htmlspecialchars($req['student_phone'] ?? '—', ENT_QUOTES, 'UTF-8') ?></span>
                    </li>
                    <li class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Clearance Term:</span>
                        <span><?= htmlspecialchars($req['academic_year'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($req['semester'], ENT_QUOTES, 'UTF-8') ?>)</span>
                    </li>
                </ul>

                <div class="mt-4">
                    <label class="form-label text-muted small fw-semibold">Clearance Justification / Reason</label>
                    <div class="p-3 bg-light rounded-3 small">
                        <?= nl2br(htmlspecialchars($req['reason'], ENT_QUOTES, 'UTF-8')) ?>
                    </div>
                </div>

                <?php if (!empty($req['receipt_id'])): ?>
                    <div class="mt-4 p-3 bg-light rounded-3 border d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-muted small d-block">Attached Payment Receipt:</span>
                            <strong class="text-dark small"><?= htmlspecialchars($req['receipt_filename'], ENT_QUOTES, 'UTF-8') ?></strong>
                        </div>
                        <a href="/clearance/receipt/<?= $req['receipt_id'] ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-eye me-1"></i> Inspect Receipt
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Signatory Action Panel -->
    <div class="col-lg-6">
        <div class="card gc-card shadow-sm h-100">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="fw-bold mb-0 text-primary">
                    <i class="bi bi-pen-fill me-2"></i>Office Signatory Action
                </h5>
            </div>
            <div class="card-body p-4 d-flex flex-column justify-content-between">
                <div>
                    <div class="p-3 rounded-3 mb-4 <?= $isMyTurn ? 'bg-primary-subtle border border-primary-subtle' : 'bg-light' ?>">
                        <h6 class="fw-bold mb-1 text-primary">Office: <?= htmlspecialchars($office['office_name'], ENT_QUOTES, 'UTF-8') ?></h6>
                        <small class="text-secondary d-block">
                            Sequence Step: <strong>#<?= $office['sequence_number'] ?> of 15</strong> &bull; 
                            Current Office Status: <strong><?= $myApproval['status'] ?? 'LOCKED' ?></strong>
                        </small>
                    </div>

                    <p class="text-muted small">
                        Before approving, ensure that the student has fulfilled all obligations concerning your office (no outstanding fees, unreturned library materials, pending property returns, or departmental encumbrances).
                    </p>
                </div>

                <?php if ($isMyTurn): ?>
                    <div class="d-flex flex-column gap-3 mt-4">
                        <button class="btn btn-success py-3 fw-bold fs-6" data-bs-toggle="modal" data-bs-target="#approveModal">
                            <i class="bi bi-check2-circle me-1"></i> Approve Clearance Step
                        </button>
                        <button class="btn btn-outline-danger py-2 fw-semibold" data-bs-toggle="modal" data-bs-target="#rejectModal">
                            <i class="bi bi-x-circle me-1"></i> Reject with Mandatory Explanation
                        </button>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4 text-muted border rounded-3 bg-light">
                        <i class="bi bi-lock-fill fs-2 d-block mb-2 text-secondary"></i>
                        <p class="mb-0 fw-semibold">Action Unavailable</p>
                        <small>This request cannot be signed by your office at this stage.</small>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Authoritative Institutional Records Verification Box -->
<?php if (!empty($verification) && !empty($verification['snapshot'])): ?>
    <?php 
        $snap = $verification['snapshot'];
        $items = $verification['record_items'] ?? [];
        $isClear = ($snap['verification_status'] === 'CLEAR');
        $isOutstanding = ($snap['verification_status'] === 'OUTSTANDING');
        $isUnavailable = ($snap['verification_status'] === 'UNAVAILABLE');
    ?>
    <div class="card gc-card shadow-sm mb-4 border-<?= $isClear ? 'success' : ($isOutstanding ? 'danger' : 'warning') ?>">
        <div class="card-header bg-white py-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-hdd-network-fill fs-5 text-<?= $isClear ? 'success' : ($isOutstanding ? 'danger' : 'warning') ?>"></i>
                <h5 class="fw-bold mb-0 text-dark">
                    Institutional Source Verification: <span class="text-primary"><?= htmlspecialchars($snap['source_system_name'], ENT_QUOTES, 'UTF-8') ?></span>
                </h5>
            </div>
            <div class="d-flex align-items-center gap-2">
                <form action="/office/requests/<?= $req['id'] ?>/refresh-verification" method="POST" class="m-0">
                    <?= \App\Helpers\Csrf::field() ?>
                    <button type="submit" class="btn btn-sm btn-outline-primary d-flex align-items-center gap-1 shadow-sm" title="Re-query source system">
                        <i class="bi bi-arrow-repeat"></i> Refresh Verification
                    </button>
                </form>
            </div>
        </div>
        <div class="card-body p-4">
            <!-- Headline Status Banner -->
            <div class="alert alert-<?= $isClear ? 'success' : ($isOutstanding ? 'danger' : 'warning') ?> d-flex align-items-center justify-content-between gap-3 mb-3">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi <?= $isClear ? 'bi-check-circle-fill' : ($isOutstanding ? 'bi-exclamation-triangle-fill' : 'bi-exclamation-circle-fill') ?> fs-4"></i>
                    <div>
                        <h6 class="fw-bold mb-0"><?= htmlspecialchars($snap['summary_headline'], ENT_QUOTES, 'UTF-8') ?></h6>
                        <small class="d-block opacity-75">
                            Source System: <strong><?= htmlspecialchars($snap['source_system_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                            <?php if (!empty($snap['source_reference_code'])): ?>
                                &bull; Source Ref: <code><?= htmlspecialchars($snap['source_reference_code'], ENT_QUOTES, 'UTF-8') ?></code>
                            <?php endif; ?>
                            &bull; Last Synchronized: <?= date('M d, Y H:i:s', strtotime($snap['last_sync_timestamp'])) ?>
                        </small>
                    </div>
                </div>
                <span class="badge bg-<?= $isClear ? 'success' : ($isOutstanding ? 'danger' : 'warning text-dark') ?> fs-6 text-uppercase px-3 py-2">
                    <?= htmlspecialchars($snap['verification_status'], ENT_QUOTES, 'UTF-8') ?>
                </span>
            </div>

            <!-- Record Items Table -->
            <?php if (!empty($items)): ?>
                <div class="table-responsive">
                    <table class="table table-custom align-middle mb-0 small">
                        <thead>
                            <tr>
                                <th>Item Identifier</th>
                                <th>Record Title & Description</th>
                                <th>Status</th>
                                <th>Obligation Amount</th>
                                <th>Issue Date</th>
                                <th>Due Date</th>
                                <th>Return / Settlement Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                                <tr class="<?= $item['status'] === 'OUTSTANDING' || $item['status'] === 'OVERDUE' ? 'table-danger' : '' ?>">
                                    <td class="font-monospace fw-semibold"><?= htmlspecialchars($item['item_identifier'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <div class="fw-semibold text-dark"><?= htmlspecialchars($item['item_title'], ENT_QUOTES, 'UTF-8') ?></div>
                                        <small class="text-muted"><?= htmlspecialchars($item['record_type'], ENT_QUOTES, 'UTF-8') ?></small>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?= in_array($item['status'], ['CLEAR', 'PAID', 'RETURNED'], true) ? 'success' : 'danger' ?>">
                                            <?= htmlspecialchars($item['status'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td class="fw-bold <?= (float)$item['obligation_amount'] > 0 ? 'text-danger' : 'text-muted' ?>">
                                        <?= (float)$item['obligation_amount'] > 0 ? number_format((float)$item['obligation_amount'], 2) . ' ETB' : '0.00 ETB' ?>
                                    </td>
                                    <td><?= !empty($item['issue_date']) ? htmlspecialchars($item['issue_date'], ENT_QUOTES, 'UTF-8') : '—' ?></td>
                                    <td><?= !empty($item['due_date']) ? htmlspecialchars($item['due_date'], ENT_QUOTES, 'UTF-8') : '—' ?></td>
                                    <td><?= !empty($item['return_date']) ? htmlspecialchars($item['return_date'], ENT_QUOTES, 'UTF-8') : '<span class="text-muted">Pending</span>' ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="p-3 bg-light rounded-3 text-center text-muted">
                    <i class="bi bi-info-circle me-1"></i> No individual record obligations found for this student.
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<!-- 15 Stages Progression & Audit Trail -->
<div class="card gc-card shadow-sm mb-4">
    <div class="card-header bg-white py-3 border-bottom">
        <h5 class="fw-bold mb-0 text-primary"><i class="bi bi-diagram-3 me-2"></i>Clearance Stages Status</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom mb-0">
                <thead>
                    <tr>
                        <th style="width: 70px;">Step</th>
                        <th>Office Name</th>
                        <th>Status</th>
                        <th>Signatory Officer</th>
                        <th>Decision Date</th>
                        <th>Comments / Notes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($allStages as $stage): ?>
                        <tr class="<?= $stage['sequence_number'] == $office['sequence_number'] ? 'table-primary' : '' ?>">
                            <td><span class="badge bg-secondary"><?= $stage['sequence_number'] ?></span></td>
                            <td class="fw-semibold">
                                <?= htmlspecialchars($stage['office_name'], ENT_QUOTES, 'UTF-8') ?>
                                <?php if ($stage['sequence_number'] == $office['sequence_number']): ?>
                                    <span class="badge bg-primary ms-1">Your Office</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-<?= $stage['status'] === 'APPROVED' ? 'success' : ($stage['status'] === 'REJECTED' ? 'danger' : ($stage['status'] === 'PENDING' ? 'primary' : 'light text-muted')) ?>">
                                    <?= $stage['status'] ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($stage['staff_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="small text-muted"><?= !empty($stage['decision_at']) ? date('M d, Y H:i', strtotime($stage['decision_at'])) : '—' ?></td>
                            <td class="small text-danger fw-semibold">
                                <?= htmlspecialchars($stage['rejection_reason'] ?: ($stage['comments'] ?: '—'), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Approve Modal -->
<div class="modal fade" id="approveModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-check-circle me-2"></i>Approve Clearance (Step <?= $office['sequence_number'] ?>)</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="/office/requests/<?= $req['id'] ?>/approve" method="POST">
                <?= \App\Helpers\Csrf::field() ?>
                <div class="modal-body p-4">
                    <p class="mb-3">
                        Are you sure you want to approve this clearance step for <strong><?= htmlspecialchars($req['student_full_name'], ENT_QUOTES, 'UTF-8') ?></strong>?
                        This will record your signature and forward the request to the next office in sequence.
                    </p>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Optional Comments / Verification Notes</label>
                        <textarea name="comments" class="form-control" rows="2" placeholder="e.g. Verified zero book debt in KOHA system"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success btn-sm px-4 fw-semibold">Confirm Approval</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reject Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-exclamation-octagon me-2"></i>Reject Clearance (Step <?= $office['sequence_number'] ?>)</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="/office/requests/<?= $req['id'] ?>/reject" method="POST">
                <?= \App\Helpers\Csrf::field() ?>
                <div class="modal-body p-4">
                    <div class="alert alert-danger py-2 small mb-3">
                        A clear, specific explanation is mandatory so that the student understands what problem must be resolved.
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Mandatory Reason for Rejection <span class="text-danger">*</span></label>
                        <textarea name="rejection_reason" class="form-control" rows="3" required placeholder="Specify unreturned book title, unpaid fee amount, or missing document..."></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Additional Guidance / Comments (Optional)</label>
                        <textarea name="comments" class="form-control" rows="2" placeholder="e.g. Please report to Room 102 with replacement receipt"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger btn-sm px-4 fw-semibold">Confirm Rejection</button>
                </div>
            </form>
        </div>
    </div>
</div>
