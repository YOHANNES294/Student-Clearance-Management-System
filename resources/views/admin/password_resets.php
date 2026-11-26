<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-primary mb-1">Password Reset Requests</h3>
        <p class="text-muted small mb-0">Review identity justifications and issue secure temporary login credentials</p>
    </div>
</div>

<div class="card gc-card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom mb-0">
                <thead>
                    <tr>
                        <th>Req #</th>
                        <th>User Account</th>
                        <th>Role</th>
                        <th>Student Reason</th>
                        <th>Status</th>
                        <th>Temporary Credential</th>
                        <th>Requested Date</th>
                        <th class="text-end">Decision</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($resets)): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">No password reset requests found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($resets as $r): ?>
                            <tr>
                                <td>#<?= $r['id'] ?></td>
                                <td>
                                    <span class="fw-bold text-primary"><?= htmlspecialchars($r['full_name'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <div class="small text-muted font-monospace">@<?= htmlspecialchars($r['username'], ENT_QUOTES, 'UTF-8') ?></div>
                                </td>
                                <td>
                                    <span class="badge bg-secondary text-uppercase" style="font-size: 0.72rem;"><?= htmlspecialchars($r['role'], ENT_QUOTES, 'UTF-8') ?></span>
                                </td>
                                <td class="small" style="max-width: 250px;">
                                    <?= htmlspecialchars($r['reason'], ENT_QUOTES, 'UTF-8') ?>
                                </td>
                                <td>
                                    <?php if ($r['status'] === 'PENDING'): ?>
                                        <span class="badge bg-warning text-dark">Pending Review</span>
                                    <?php elseif ($r['status'] === 'APPROVED'): ?>
                                        <span class="badge bg-success">Approved</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Rejected</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($r['temp_password'])): ?>
                                        <span class="badge bg-dark font-monospace user-select-all"><?= htmlspecialchars($r['temp_password'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="small text-muted"><?= date('M d, Y H:i', strtotime($r['created_at'])) ?></td>
                                <td class="text-end">
                                    <?php if ($r['status'] === 'PENDING'): ?>
                                        <button class="btn btn-sm btn-success me-1" data-bs-toggle="modal" data-bs-target="#approveModal<?= $r['id'] ?>">Approve</button>
                                        <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rejectModal<?= $r['id'] ?>">Reject</button>

                                        <!-- Approve Modal -->
                                        <div class="modal fade text-start" id="approveModal<?= $r['id'] ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header bg-success text-white">
                                                        <h6 class="modal-title fw-bold">Approve Password Reset (#<?= $r['id'] ?>)</h6>
                                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <form action="/admin/password-resets/<?= $r['id'] ?>" method="POST">
                                                        <?= \App\Helpers\Csrf::field() ?>
                                                        <input type="hidden" name="action" value="approve">
                                                        <div class="modal-body p-4">
                                                            <p>Approving will generate a one-time temporary password. The user will be required to change it on their next login.</p>
                                                            <div class="mb-3">
                                                                <label class="form-label fw-semibold small">Admin Verification Notes (Optional)</label>
                                                                <textarea name="admin_notes" class="form-control" rows="2" placeholder="e.g. Identity verified via student card in person"></textarea>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer bg-light">
                                                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                            <button type="submit" class="btn btn-success btn-sm px-3">Confirm & Issue Temp Password</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Reject Modal -->
                                        <div class="modal fade text-start" id="rejectModal<?= $r['id'] ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header bg-danger text-white">
                                                        <h6 class="modal-title fw-bold">Reject Password Reset (#<?= $r['id'] ?>)</h6>
                                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <form action="/admin/password-resets/<?= $r['id'] ?>" method="POST">
                                                        <?= \App\Helpers\Csrf::field() ?>
                                                        <input type="hidden" name="action" value="reject">
                                                        <div class="modal-body p-4">
                                                            <div class="mb-3">
                                                                <label class="form-label fw-semibold small">Reason for Rejection <span class="text-danger">*</span></label>
                                                                <textarea name="admin_notes" class="form-control" rows="3" required placeholder="Explain why identity verification failed"></textarea>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer bg-light">
                                                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                            <button type="submit" class="btn btn-danger btn-sm px-3">Reject Request</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted small">Processed</span>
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
