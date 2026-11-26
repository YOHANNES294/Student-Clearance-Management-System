<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-primary mb-1">Office Approval History</h3>
        <p class="text-muted small mb-0">Complete historical log of all clearance requests processed by <strong><?= htmlspecialchars($office['office_name'], ENT_QUOTES, 'UTF-8') ?></strong></p>
    </div>
</div>

<div class="card gc-card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom mb-0">
                <thead>
                    <tr>
                        <th>Request #</th>
                        <th>Student Name & ID</th>
                        <th>Clearance Type</th>
                        <th>Decision</th>
                        <th>Signatory Staff</th>
                        <th>Decision Timestamp</th>
                        <th>Reason / Notes</th>
                        <th class="text-end">View</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($decisions)): ?>
                        <tr><td colspan="8" class="text-center text-muted py-5">No past decisions recorded for this office.</td></tr>
                    <?php else: ?>
                        <?php foreach ($decisions as $d): ?>
                            <tr>
                                <td><span class="font-monospace fw-bold text-primary">#<?= htmlspecialchars($d['request_number'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td>
                                    <div class="fw-bold text-dark"><?= htmlspecialchars($d['student_full_name'], ENT_QUOTES, 'UTF-8') ?></div>
                                    <div class="small font-monospace text-muted"><?= htmlspecialchars($d['student_id_code'], ENT_QUOTES, 'UTF-8') ?></div>
                                </td>
                                <td><span class="badge bg-light text-dark"><?= htmlspecialchars($d['clearance_type_name'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td>
                                    <span class="badge bg-<?= $d['status'] === 'APPROVED' ? 'success' : 'danger' ?>">
                                        <?= $d['status'] ?>
                                    </span>
                                </td>
                                <td class="small"><?= htmlspecialchars($d['staff_name'] ?? 'Staff', ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="small text-muted"><?= date('M d, Y H:i', strtotime($d['decision_at'])) ?></td>
                                <td class="small text-truncate" style="max-width: 200px;">
                                    <?= htmlspecialchars($d['rejection_reason'] ?: ($d['comments'] ?: '—'), ENT_QUOTES, 'UTF-8') ?>
                                </td>
                                <td class="text-end">
                                    <a href="/office/requests/<?= $d['clearance_request_id'] ?>" class="btn btn-sm btn-outline-primary">
                                        Details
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
