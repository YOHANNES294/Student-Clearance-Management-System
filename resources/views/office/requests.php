<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-primary mb-1">Actionable Clearance Requests</h3>
        <p class="text-muted small mb-0">
            Pending clearance files that have arrived at <strong>Step <?= $office['sequence_number'] ?>: <?= htmlspecialchars($office['office_name'], ENT_QUOTES, 'UTF-8') ?></strong>
        </p>
    </div>
</div>

<!-- Search Bar -->
<div class="card gc-card mb-4 p-3 shadow-sm">
    <form action="/office/requests" method="GET" class="row g-2 align-items-center">
        <div class="col-md-9">
            <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                <input type="text" name="search" class="form-control" placeholder="Search by student name, ID code, or request number..." value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
            </div>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1">Search</button>
            <a href="/office/requests" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>
</div>

<!-- Requests Table -->
<div class="card gc-card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom mb-0">
                <thead>
                    <tr>
                        <th>Request #</th>
                        <th>Student Name & ID</th>
                        <th>Department</th>
                        <th>Clearance Type</th>
                        <th>Payment Receipt</th>
                        <th>Queued Date</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($requests)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary"></i>
                                <p class="mb-0">No pending clearance requests are waiting for this office.</p>
                                <small>Future requests will appear automatically as preceding offices complete their approval.</small>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($requests as $r): ?>
                            <tr>
                                <td><span class="font-monospace fw-bold text-primary">#<?= htmlspecialchars($r['request_number'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td>
                                    <div class="fw-bold text-dark"><?= htmlspecialchars($r['student_full_name'], ENT_QUOTES, 'UTF-8') ?></div>
                                    <div class="small font-monospace text-muted"><?= htmlspecialchars($r['student_id_code'], ENT_QUOTES, 'UTF-8') ?></div>
                                </td>
                                <td class="small"><?= htmlspecialchars($r['department_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><span class="badge bg-light text-dark"><?= htmlspecialchars($r['clearance_type_name'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td>
                                    <?php if (!empty($r['receipt_id'])): ?>
                                        <a href="/clearance/receipt/<?= $r['receipt_id'] ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                                            <i class="bi bi-receipt me-1"></i> View Slip
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted small">No receipt</span>
                                    <?php endif; ?>
                                </td>
                                <td class="small text-muted"><?= date('M d, Y H:i', strtotime($r['submitted_at'])) ?></td>
                                <td class="text-end">
                                    <a href="/office/requests/<?= $r['id'] ?>" class="btn btn-sm btn-primary fw-semibold">
                                        <i class="bi bi-pencil-square me-1"></i> Review & Sign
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
