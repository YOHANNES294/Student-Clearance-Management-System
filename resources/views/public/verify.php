<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Official Certificate Verification - Global College</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/assets/css/style.css" rel="stylesheet">
    <style>
        body {
            background-color: #f1f5f9;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }
        .verification-card {
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            border: 1px solid #e2e8f0;
            max-width: 540px;
            width: 100%;
            overflow: hidden;
        }
        .verification-header {
            background-color: #1e3a8a;
            color: #ffffff;
            padding: 2rem;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="verification-card">
        <div class="verification-header">
            <div class="d-inline-flex p-3 rounded-circle bg-white text-primary mb-2 shadow-sm">
                <i class="bi bi-mortarboard-fill fs-2"></i>
            </div>
            <h4 class="fw-bold mb-1">GLOBAL COLLEGE</h4>
            <div class="text-white-50 small">Ambo Campus &bull; Office of the Registrar</div>
            <div class="badge bg-light text-primary mt-2 font-monospace">Public Certificate Verification Portal</div>
        </div>

        <div class="p-4 p-md-5">
            <?php if ($result === null): ?>
                <div class="text-center">
                    <div class="d-inline-flex p-3 rounded-circle bg-danger bg-opacity-10 text-danger mb-3">
                        <i class="bi bi-x-circle-fill fs-1"></i>
                    </div>
                    <h4 class="fw-bold text-danger mb-2">Invalid Certificate Token</h4>
                    <p class="text-muted small mb-4">
                        The requested verification token does not match any record in the Global College official database. 
                        This document may be forged, corrupted, or invalid.
                    </p>
                    <div class="p-2 bg-light rounded text-muted font-monospace small mb-4 user-select-all">
                        Token: <?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                </div>
            <?php elseif ($result['is_revoked']): ?>
                <div class="text-center">
                    <div class="d-inline-flex p-3 rounded-circle bg-warning bg-opacity-10 text-warning mb-3">
                        <i class="bi bi-exclamation-triangle-fill fs-1 text-danger"></i>
                    </div>
                    <h4 class="fw-bold text-danger mb-2">Certificate Has Been Revoked</h4>
                    <p class="text-muted small mb-4">
                        This clearance certificate was previously issued but has been formally revoked by the Registrar Office.
                    </p>

                    <div class="list-group list-group-flush text-start small border rounded-3 mb-4">
                        <div class="list-group-item d-flex justify-content-between">
                            <span class="text-muted">Certificate No:</span>
                            <strong class="font-monospace"><?= htmlspecialchars($result['certificate_number'], ENT_QUOTES, 'UTF-8') ?></strong>
                        </div>
                        <div class="list-group-item d-flex justify-content-between">
                            <span class="text-muted">Student Name:</span>
                            <strong><?= htmlspecialchars($result['student_full_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                        </div>
                        <div class="list-group-item d-flex justify-content-between">
                            <span class="text-muted">Clearance Type:</span>
                            <span><?= htmlspecialchars($result['clearance_type'], ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div class="list-group-item d-flex justify-content-between text-danger">
                            <span>Revocation Reason:</span>
                            <strong><?= htmlspecialchars($result['revocation_reason'] ?? 'Administrative action', ENT_QUOTES, 'UTF-8') ?></strong>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <!-- Authentic and Valid -->
                <div class="text-center">
                    <div class="d-inline-flex p-3 rounded-circle bg-success bg-opacity-10 text-success mb-3">
                        <i class="bi bi-patch-check-fill fs-1"></i>
                    </div>
                    <h4 class="fw-bold text-success mb-1">Authentic & Valid Certificate</h4>
                    <p class="text-muted small mb-4">Official clearance record verified against the Global College database.</p>

                    <div class="list-group list-group-flush text-start small border rounded-3 mb-4">
                        <div class="list-group-item d-flex justify-content-between py-2">
                            <span class="text-muted">Certificate Ref:</span>
                            <strong class="font-monospace text-primary"><?= htmlspecialchars($result['certificate_number'], ENT_QUOTES, 'UTF-8') ?></strong>
                        </div>
                        <div class="list-group-item d-flex justify-content-between py-2">
                            <span class="text-muted">Student Full Name:</span>
                            <strong class="text-dark"><?= htmlspecialchars($result['student_full_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                        </div>
                        <div class="list-group-item d-flex justify-content-between py-2">
                            <span class="text-muted">Clearance Type:</span>
                            <span><?= htmlspecialchars($result['clearance_type'], ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div class="list-group-item d-flex justify-content-between py-2">
                            <span class="text-muted">Academic Department:</span>
                            <span><?= htmlspecialchars($result['department'], ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div class="list-group-item d-flex justify-content-between py-2">
                            <span class="text-muted">Issue Date:</span>
                            <span><?= date('F d, Y', strtotime($result['issued_at'])) ?></span>
                        </div>
                        <div class="list-group-item d-flex justify-content-between py-2 bg-light">
                            <span class="text-muted">Verification Status:</span>
                            <span class="badge bg-success">Officially Cleared & Approved</span>
                        </div>
                    </div>

                    <div class="alert alert-info py-2 small mb-0 text-start">
                        <i class="bi bi-shield-lock me-1"></i> In accordance with institutional privacy policies, student ID, payment receipts, and internal approval notes are kept private.
                    </div>
                </div>
            <?php endif; ?>

            <div class="text-center mt-4">
                <a href="/" class="btn btn-outline-primary btn-sm px-4">
                    <i class="bi bi-house me-1"></i> Return to Global College Portal
                </a>
            </div>
        </div>
    </div>
</body>
</html>
