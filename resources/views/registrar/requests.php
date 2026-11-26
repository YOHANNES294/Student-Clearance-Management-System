<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-primary mb-1"><?= __('clearance_requests') ?></h3>
        <p class="text-muted small mb-0">Master repository of all student clearances across the 15-stage sequence</p>
    </div>
    <a href="/registrar/reports" class="btn btn-outline-primary">
        <i class="bi bi-file-earmark-bar-graph me-1"></i> Reports & Exports
    </a>
</div>

<!-- Filters -->
<div class="card gc-card mb-4 p-3 shadow-sm">
    <form action="/registrar/requests" method="GET" class="row g-2 align-items-center">
        <div class="col-md-4">
            <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                <input type="text" name="search" class="form-control" placeholder="Search student name, ID, or request #..." value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
            </div>
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">-- All Statuses --</option>
                <option value="SUBMITTED" <?= $statusFilter === 'SUBMITTED' ? 'selected' : '' ?>>Submitted</option>
                <option value="IN_PROGRESS" <?= $statusFilter === 'IN_PROGRESS' ? 'selected' : '' ?>>In Progress</option>
                <option value="COMPLETED" <?= $statusFilter === 'COMPLETED' ? 'selected' : '' ?>>Completed</option>
                <option value="REJECTED" <?= $statusFilter === 'REJECTED' ? 'selected' : '' ?>>Rejected</option>
                <option value="APPEAL_PENDING" <?= $statusFilter === 'APPEAL_PENDING' ? 'selected' : '' ?>>Appeal Pending</option>
            </select>
        </div>
        <div class="col-md-2">
            <select name="type_id" class="form-select">
                <option value="0">-- All Types --</option>
                <?php foreach ($clearanceTypes as $ct): ?>
                    <option value="<?= $ct['id'] ?>" <?= $typeFilter == $ct['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($ct['name'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1"><?= __('filter') ?></button>
            <a href="/registrar/requests" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>
</div>

<!-- Master Requests Table -->
<div class="card gc-card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom mb-0">
                <thead>
                    <tr>
                        <th>Request #</th>
                        <th>Student Name & ID</th>
                        <th>Department</th>
                        <th>Type</th>
                        <th>Current Stage</th>
                        <th>Status</th>
                        <th>Submission Date</th>
                        <th class="text-end">Inspect</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($requests)): ?>
                        <tr><td colspan="8" class="text-center text-muted py-5">No clearance requests matching criteria.</td></tr>
                    <?php else: ?>
                        <?php foreach ($requests as $r): ?>
                            <tr>
                                <td><span class="font-monospace fw-bold text-primary">#<?= $r['request_number'] ?></span></td>
                                <td>
                                    <div class="fw-bold text-dark"><?= htmlspecialchars($r['student_full_name'], ENT_QUOTES, 'UTF-8') ?></div>
                                    <div class="small font-monospace text-muted"><?= htmlspecialchars($r['student_id_code'], ENT_QUOTES, 'UTF-8') ?></div>
                                </td>
                                <td class="small"><?= htmlspecialchars($r['department_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><span class="badge bg-light text-dark"><?= htmlspecialchars($r['clearance_type_name'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td>
                                    <span class="badge bg-secondary-subtle text-dark">
                                        Step <?= $r['current_office_sequence'] ?>: <?= htmlspecialchars($r['current_office_name'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td><span class="badge badge-status badge-status-<?= $r['status'] ?>"><?= str_replace('_', ' ', $r['status']) ?></span></td>
                                <td class="small text-muted"><?= date('M d, Y H:i', strtotime($r['submitted_at'])) ?></td>
                                <td class="text-end">
                                    <a href="/registrar/requests/<?= $r['id'] ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-eye"></i> Details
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
