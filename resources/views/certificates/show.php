<div class="d-flex justify-content-between align-items-center mb-4 no-print">
    <div>
        <h4 class="fw-bold text-primary mb-1">Official Institutional Clearance Certificate</h4>
        <p class="text-muted small mb-0">Authorized and digitally verifiable document</p>
    </div>
    <div class="d-flex gap-2">
        <button onclick="window.print()" class="btn btn-primary">
            <i class="bi bi-printer me-1"></i> Print / Save as PDF
        </button>
        <a href="/student/certificates" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back
        </a>
    </div>
</div>

<div class="certificate-container">
    <div class="certificate-inner-border">
        <!-- Certificate Header -->
        <div class="certificate-header">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="text-start">
                    <span class="badge bg-primary text-uppercase px-2 py-1 font-monospace" style="font-size: 0.75rem;">
                        REF: <?= htmlspecialchars($cert['certificate_number'], ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </div>
                <div class="text-center">
                    <div class="d-inline-flex p-3 rounded-circle bg-light border border-primary text-primary mb-2 shadow-sm">
                        <i class="bi bi-mortarboard-fill fs-2"></i>
                    </div>
                    <h2 class="fw-bold mb-0 text-primary" style="letter-spacing: 2px;">GLOBAL COLLEGE</h2>
                    <h5 class="fw-semibold text-secondary mb-0">AMBO CAMPUS</h5>
                    <small class="text-muted font-monospace">OFFICE OF THE REGISTRAR</small>
                </div>
                <div class="text-end">
                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1" style="font-size: 0.75rem;">
                        <i class="bi bi-shield-check me-1"></i> VERIFIED
                    </span>
                </div>
            </div>

            <div class="certificate-title mt-4">
                CERTIFICATE OF CLEARANCE
            </div>
            <p class="text-muted fst-italic mb-0 small">
                This document certifies that the student named below has completed all institutional clearance obligations.
            </p>
        </div>

        <!-- Student Data -->
        <div class="my-4 text-start">
            <p class="lead text-center mb-4">
                This is to officially certify that
            </p>

            <div class="text-center mb-4">
                <h2 class="fw-bold text-dark text-decoration-underline text-uppercase mb-1" style="font-family: Georgia, serif;">
                    <?= htmlspecialchars($cert['student_full_name'], ENT_QUOTES, 'UTF-8') ?>
                </h2>
                <div class="font-monospace text-primary fw-bold fs-5">
                    Student ID: <?= htmlspecialchars($cert['student_id_code'], ENT_QUOTES, 'UTF-8') ?>
                </div>
            </div>

            <div class="p-3 bg-light rounded-3 border mb-4">
                <div class="row g-3 small">
                    <div class="col-sm-6">
                        <span class="text-muted">Academic Department:</span>
                        <strong class="d-block text-dark"><?= htmlspecialchars($cert['department_name'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($cert['department_code'], ENT_QUOTES, 'UTF-8') ?>)</strong>
                    </div>
                    <div class="col-sm-6">
                        <span class="text-muted">Clearance Classification:</span>
                        <strong class="d-block text-primary"><?= htmlspecialchars($cert['clearance_type_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                    </div>
                    <div class="col-sm-6">
                        <span class="text-muted">Program & Year:</span>
                        <span class="d-block"><?= htmlspecialchars($cert['program'], ENT_QUOTES, 'UTF-8') ?> &bull; Year <?= $cert['year_of_study'] ?></span>
                    </div>
                    <div class="col-sm-6">
                        <span class="text-muted">Academic Term:</span>
                        <span class="d-block"><?= htmlspecialchars($cert['academic_year'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($cert['semester'], ENT_QUOTES, 'UTF-8') ?>)</span>
                    </div>
                </div>
            </div>

            <p class="text-secondary small text-center mb-4 px-3">
                Has fulfilled all academic, administrative, financial, library, inventory, and legal responsibilities across all 
                <strong>15 authorized signatory offices</strong> of Global College Ambo Campus and is formally discharged from further claims.
            </p>
        </div>

        <!-- QR Code & Signatures Footer -->
        <div class="row align-items-center mt-5 pt-3 border-top">
            <div class="col-4 text-center">
                <div class="border-bottom border-dark pb-1 mx-auto" style="width: 170px; height: 50px;"></div>
                <div class="fw-bold small text-dark mt-1">Registrar Office Head</div>
                <small class="text-muted" style="font-size: 0.72rem;">Global College Ambo</small>
            </div>

            <div class="col-4 text-center">
                <div class="d-inline-block p-2 bg-white border rounded shadow-sm">
                    <?= $qrSvg ?>
                </div>
                <div class="mt-1 font-monospace text-muted" style="font-size: 0.65rem;">
                    SCAN TO VERIFY AUTHENTICITY
                </div>
            </div>

            <div class="col-4 text-center">
                <div class="border-bottom border-dark pb-1 mx-auto" style="width: 170px; height: 50px;"></div>
                <div class="fw-bold small text-dark mt-1">College President</div>
                <small class="text-muted" style="font-size: 0.72rem;">Executive Endorsement</small>
            </div>
        </div>

        <div class="mt-4 pt-2 text-center text-muted" style="font-size: 0.72rem;">
            <div>Issue Date: <strong><?= date('F d, Y', strtotime($cert['issued_at'])) ?></strong> &bull; Verification Token: <code class="user-select-all"><?= substr($cert['verification_token'], 0, 16) ?>...</code></div>
            <div>Direct Public Verification URL: <a href="<?= $verifyUrl ?>" target="_blank" class="text-decoration-none text-primary"><?= $verifyUrl ?></a></div>
        </div>
    </div>
</div>
