<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-primary mb-1"><?= __('new_request') ?></h3>
        <p class="text-muted small mb-0">Initiate your automated 15-stage institutional clearance procedure</p>
    </div>
    <a href="/student/dashboard" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Back to Dashboard
    </a>
</div>

<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="card gc-card shadow-sm">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="fw-bold mb-0 text-primary">
                    <i class="bi bi-file-earmark-check me-2"></i>Clearance Application Form
                </h5>
            </div>
            <div class="card-body p-4">
                <form action="/clearance/new" method="POST" enctype="multipart/form-data">
                    <?= \App\Helpers\Csrf::field() ?>

                    <!-- Read-only Student Info Banner -->
                    <div class="p-3 bg-light rounded-3 mb-4 border">
                        <div class="row g-2 small">
                            <div class="col-md-3">
                                <span class="text-muted d-block"><?= __('student_id') ?>:</span>
                                <strong class="font-monospace text-primary"><?= htmlspecialchars($student['student_id_code'], ENT_QUOTES, 'UTF-8') ?></strong>
                            </div>
                            <div class="col-md-3">
                                <span class="text-muted d-block"><?= __('full_name') ?>:</span>
                                <strong><?= htmlspecialchars($student['full_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                            </div>
                            <div class="col-md-3">
                                <span class="text-muted d-block"><?= __('department') ?>:</span>
                                <strong><?= htmlspecialchars($student['department_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                            </div>
                            <div class="col-md-3">
                                <span class="text-muted d-block"><?= __('program') ?>:</span>
                                <span><?= htmlspecialchars($student['program'], ENT_QUOTES, 'UTF-8') ?> (Year <?= $student['year_of_study'] ?>)</span>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <!-- Clearance Type -->
                        <div class="col-md-6">
                            <label for="clearance_type_id" class="form-label fw-semibold small">
                                <?= __('clearance_type') ?> <span class="text-danger">*</span>
                            </label>
                            <select name="clearance_type_id" id="clearance_type_id" class="form-select" required>
                                <option value=""><?= __('select_clearance_type') ?></option>
                                <?php foreach ($clearanceTypes as $ct): ?>
                                    <option value="<?= $ct['id'] ?>">
                                        <?= htmlspecialchars($ct['name'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text small">Applies to Graduation, Withdrawal, or Transfer across all 15 signatory offices.</div>
                        </div>

                        <!-- Academic Period -->
                        <div class="col-md-3">
                            <label class="form-label fw-semibold small"><?= __('academic_year') ?> <span class="text-danger">*</span></label>
                            <input type="text" name="academic_year" class="form-control" value="<?= htmlspecialchars($currentAcademicYear, ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold small"><?= __('semester') ?> <span class="text-danger">*</span></label>
                            <input type="text" name="semester" class="form-control" value="<?= htmlspecialchars($currentSemester, ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>

                        <!-- Reason -->
                        <div class="col-12">
                            <label for="reason" class="form-label fw-semibold small">
                                <?= __('reason_for_clearance') ?> <span class="text-danger">*</span>
                            </label>
                            <textarea name="reason" id="reason" rows="3" class="form-control" placeholder="Explain the context of your clearance request..." required></textarea>
                        </div>

                        <!-- Payment Receipt Upload -->
                        <div class="col-12">
                            <label for="receipt" class="form-label fw-semibold small">
                                <?= __('payment_receipt') ?> <span class="text-danger">*</span>
                            </label>
                            <input type="file" name="receipt" id="receipt" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                            <div class="form-text small"><?= __('payment_receipt_help') ?></div>
                        </div>

                        <!-- Declaration -->
                        <div class="col-12 mt-4">
                            <div class="form-check p-3 bg-light rounded-3 border">
                                <input class="form-check-input ms-0 me-2" type="checkbox" name="declaration" id="declaration" value="1" required>
                                <label class="form-check-label fw-semibold small text-dark" for="declaration">
                                    <?= __('declaration') ?>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="/student/dashboard" class="btn btn-outline-secondary px-4"><?= __('cancel') ?></a>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold">
                            <i class="bi bi-send-check me-1"></i> <?= __('submit_request') ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
