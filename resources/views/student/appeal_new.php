<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-primary mb-1">Submit Formal Clearance Appeal</h3>
        <p class="text-muted small mb-0">Request an executive administrative review by the Registrar Office Head</p>
    </div>
    <a href="/clearance/track/<?= $req['id'] ?>" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Back to Clearance Tracker
    </a>
</div>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card gc-card shadow-sm">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="fw-bold mb-0 text-danger"><i class="bi bi-shield-exclamation me-2"></i>Appeal Rejection Decision</h5>
            </div>
            <div class="card-body p-4">
                <!-- Rejection Summary -->
                <div class="p-3 bg-danger bg-opacity-10 border border-danger-subtle rounded-3 mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <strong class="text-danger">Rejected Office: <?= htmlspecialchars($rejectedApproval['office_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                        <span class="badge bg-danger">Step <?= $rejectedApproval['sequence_number'] ?></span>
                    </div>
                    <div class="text-dark small mt-2">
                        <strong>Official Rejection Reason:</strong>
                        <p class="mb-1 text-danger fw-semibold"><?= nl2br(htmlspecialchars($rejectedApproval['rejection_reason'] ?? '', ENT_QUOTES, 'UTF-8')) ?></p>
                        <?php if (!empty($rejectedApproval['decision_at'])): ?>
                            <small class="text-muted">Decision Recorded: <?= date('M d, Y H:i', strtotime($rejectedApproval['decision_at'])) ?></small>
                        <?php endif; ?>
                    </div>
                </div>

                <form action="/student/appeals/new/<?= $req['id'] ?>" method="POST" enctype="multipart/form-data">
                    <?= \App\Helpers\Csrf::field() ?>

                    <div class="mb-4">
                        <label for="reason" class="form-label fw-semibold small">
                            <?= __('appeal_explanation') ?> <span class="text-danger">*</span>
                        </label>
                        <textarea name="reason" id="reason" rows="4" class="form-control" placeholder="Provide factual details, payment reference numbers, or context showing that the rejection reason is inaccurate or has been fulfilled..." required></textarea>
                    </div>

                    <div class="mb-4">
                        <label for="evidence" class="form-label fw-semibold small">
                            <?= __('appeal_evidence') ?>
                        </label>
                        <input type="file" name="evidence" id="evidence" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                        <div class="form-text small">Attach bank deposit slip, clearance stamped document, or letter of waiver (PDF, JPG, PNG).</div>
                    </div>

                    <div class="alert alert-info py-2 small mb-4">
                        <i class="bi bi-info-circle me-1"></i> If the Registrar approves this appeal, Step <?= $rejectedApproval['sequence_number'] ?> will be reopened for clearance review without erasing previous records.
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="/clearance/track/<?= $req['id'] ?>" class="btn btn-outline-secondary px-4"><?= __('cancel') ?></a>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold">
                            <i class="bi bi-send-fill me-1"></i> Submit Appeal to Registrar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
