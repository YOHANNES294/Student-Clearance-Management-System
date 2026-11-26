<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-primary mb-1">Clearance Certificates Registry</h3>
        <p class="text-muted small mb-0">Authorized certificates issued to students upon 15-stage completion</p>
    </div>
</div>

<!-- Search -->
<div class="card gc-card mb-4 p-3 shadow-sm">
    <form action="/registrar/certificates" method="GET" class="row g-2 align-items-center">
        <div class="col-md-9">
            <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                <input type="text" name="search" class="form-control" placeholder="Search by certificate reference number, student name, or Student ID..." value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
            </div>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1">Search</button>
            <a href="/registrar/certificates" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>
</div>

<!-- Certificates Table -->
<div class="card gc-card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom mb-0">
                <thead>
                    <tr>
                        <th>Certificate Ref</th>
                        <th>Student Full Name & ID</th>
                        <th>Department</th>
                        <th>Clearance Type</th>
                        <th>Issue Date</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($certificates)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-5">No certificates registered yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($certificates as $c): ?>
                            <tr>
                                <td>
                                    <span class="font-monospace fw-bold text-primary"><?= htmlspecialchars($c['certificate_number'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <div class="small text-muted font-monospace"><?= substr($c['verification_token'], 0, 12) ?>...</div>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark"><?= htmlspecialchars($c['student_full_name'], ENT_QUOTES, 'UTF-8') ?></div>
                                    <div class="small font-monospace text-muted"><?= htmlspecialchars($c['student_id_code'], ENT_QUOTES, 'UTF-8') ?></div>
                                </td>
                                <td class="small"><?= htmlspecialchars($c['department_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><span class="badge bg-light text-dark"><?= htmlspecialchars($c['clearance_type_name'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td class="small text-muted"><?= date('M d, Y', strtotime($c['issued_at'])) ?></td>
                                <td>
                                    <?php if ($c['is_revoked']): ?>
                                        <span class="badge bg-danger" title="<?= htmlspecialchars($c['revocation_reason'] ?? '', ENT_QUOTES, 'UTF-8') ?>">Revoked</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">Valid</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <a href="/clearance/certificate/<?= $c['clearance_request_id'] ?>" target="_blank" class="btn btn-sm btn-outline-primary me-1">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                    <a href="/verify/<?= $c['verification_token'] ?>" target="_blank" class="btn btn-sm btn-outline-info me-1" title="Public Verification Link">
                                        <i class="bi bi-qr-code-scan"></i>
                                    </a>
                                    <?php if (!$c['is_revoked']): ?>
                                        <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#revokeModal<?= $c['id'] ?>" title="Revoke Certificate">
                                            <i class="bi bi-slash-circle"></i> Revoke
                                        </button>

                                        <!-- Revoke Modal -->
                                        <div class="modal fade text-start" id="revokeModal<?= $c['id'] ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header bg-danger text-white">
                                                        <h5 class="modal-title fw-bold">Revoke Certificate #<?= $c['certificate_number'] ?></h5>
                                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <form action="/registrar/certificates/<?= $c['id'] ?>/revoke" method="POST">
                                                        <?= \App\Helpers\Csrf::field() ?>
                                                        <div class="modal-body p-4">
                                                            <p class="text-danger fw-semibold">
                                                                Warning: Revoking this certificate will immediately cause public QR code checks to report REVOKED.
                                                            </p>
                                                            <div class="mb-3">
                                                                <label class="form-label fw-semibold small">Mandatory Revocation Reason <span class="text-danger">*</span></label>
                                                                <textarea name="revocation_reason" class="form-control" rows="3" required placeholder="State official justification for revocation (e.g. Unreturned property reported post-clearance)"></textarea>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer bg-light">
                                                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                            <button type="submit" class="btn btn-danger btn-sm px-4 fw-semibold">Confirm Revocation</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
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
