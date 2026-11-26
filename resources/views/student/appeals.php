<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-primary mb-1"><?= __('appeals') ?></h3>
        <p class="text-muted small mb-0">Follow your formal clearance rejection appeals and review Registrar decisions</p>
    </div>
</div>

<div class="card gc-card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom mb-0">
                <thead>
                    <tr>
                        <th>Appeal #</th>
                        <th>Clearance Request</th>
                        <th>Rejected Office</th>
                        <th>Appeal Reason</th>
                        <th>Status</th>
                        <th>Registrar Decision</th>
                        <th>Submitted Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($appeals)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                <i class="bi bi-shield-check fs-1 d-block mb-2 text-secondary"></i>
                                <p class="mb-0">You have not submitted any appeals.</p>
                                <small>Appeals can be filed if any office rejects your clearance request.</small>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($appeals as $a): ?>
                            <tr>
                                <td><span class="font-monospace fw-bold text-primary">#<?= $a['id'] ?></span></td>
                                <td>
                                    <a href="/clearance/track/<?= $a['clearance_request_id'] ?>" class="font-monospace fw-semibold text-decoration-none">
                                        #<?= htmlspecialchars($a['request_number'], ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                    <small class="text-muted d-block"><?= htmlspecialchars($a['clearance_type_name'], ENT_QUOTES, 'UTF-8') ?></small>
                                </td>
                                <td class="fw-medium"><?= htmlspecialchars($a['office_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="small" style="max-width: 250px;">
                                    <?= htmlspecialchars($a['student_reason'], ENT_QUOTES, 'UTF-8') ?>
                                </td>
                                <td>
                                    <?php if ($a['status'] === 'SUBMITTED' || $a['status'] === 'UNDER_REVIEW'): ?>
                                        <span class="badge bg-warning text-dark">Under Review</span>
                                    <?php elseif ($a['status'] === 'APPROVED'): ?>
                                        <span class="badge bg-success">Appeal Approved</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Appeal Rejected</span>
                                    <?php endif; ?>
                                </td>
                                <td class="small">
                                    <?php if (!empty($a['registrar_decision_notes'])): ?>
                                        <div class="fw-semibold text-dark"><?= htmlspecialchars($a['registrar_decision_notes'], ENT_QUOTES, 'UTF-8') ?></div>
                                        <small class="text-muted"><?= htmlspecialchars($a['registrar_name'] ?? 'Registrar', ENT_QUOTES, 'UTF-8') ?> &bull; <?= date('M d, Y', strtotime($a['decided_at'])) ?></small>
                                    <?php else: ?>
                                        <span class="text-muted">Awaiting decision</span>
                                    <?php endif; ?>
                                </td>
                                <td class="small text-muted"><?= date('M d, Y', strtotime($a['created_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
