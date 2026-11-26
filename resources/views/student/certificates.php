<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-primary mb-1"><?= __('my_certificates') ?></h3>
        <p class="text-muted small mb-0">Official institutional clearance certificates with verifiable QR verification codes</p>
    </div>
</div>

<div class="card gc-card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom mb-0">
                <thead>
                    <tr>
                        <th>Certificate No.</th>
                        <th>Clearance Request</th>
                        <th>Clearance Type</th>
                        <th>Issue Date</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($certificates)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5">
                                <i class="bi bi-patch-question fs-1 d-block mb-2 text-secondary"></i>
                                <p class="mb-0">You have no clearance certificates issued yet.</p>
                                <small>Certificates are automatically authorized after all 15 offices sign off on your clearance.</small>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($certificates as $c): ?>
                            <tr>
                                <td>
                                    <span class="fw-bold font-monospace text-primary fs-6">
                                        <?= htmlspecialchars($c['certificate_number'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td><span class="font-monospace">#<?= htmlspecialchars($c['request_number'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td class="fw-medium"><?= htmlspecialchars($c['clearance_type_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="text-muted small"><?= date('M d, Y', strtotime($c['issued_at'])) ?></td>
                                <td>
                                    <?php if ($c['is_revoked']): ?>
                                        <span class="badge bg-danger">Revoked</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">Valid & Verified</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <a href="/clearance/certificate/<?= $c['clearance_request_id'] ?>" class="btn btn-sm btn-primary">
                                        <i class="bi bi-printer me-1"></i> Print / Download PDF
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
