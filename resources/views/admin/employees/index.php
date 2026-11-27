<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h3 class="fw-bold text-primary mb-1">
            <i class="bi bi-person-badge-fill me-2"></i>HR Employee Directory & Synchronization
        </h3>
        <p class="text-muted small mb-0">
            Authoritative staff registry synced from Global College HR Management System (HRMS)
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="/admin/employees/create" class="btn btn-outline-primary d-flex align-items-center gap-1 shadow-sm">
            <i class="bi bi-person-plus-fill"></i> Manual Registration
        </a>
        <form action="/admin/employees/sync" method="POST" class="m-0">
            <?= \App\Helpers\Csrf::field() ?>
            <button type="submit" class="btn btn-primary d-flex align-items-center gap-1 shadow-sm">
                <i class="bi bi-arrow-repeat"></i> Sync from HRMS Now
            </button>
        </form>
    </div>
</div>

<!-- Metrics Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card gc-card shadow-sm h-100">
            <div class="card-body p-3 d-flex align-items-center gap-3">
                <div class="bg-primary-subtle text-primary p-3 rounded-3">
                    <i class="bi bi-people-fill fs-3"></i>
                </div>
                <div>
                    <div class="text-muted small">Total HR Employees</div>
                    <h4 class="fw-bold mb-0 text-dark"><?= number_format($metrics['total']) ?></h4>
                    <small class="text-muted">Master HRMS Roster</small>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card gc-card shadow-sm h-100">
            <div class="card-body p-3 d-flex align-items-center gap-3">
                <div class="bg-success-subtle text-success p-3 rounded-3">
                    <i class="bi bi-person-check-fill fs-3"></i>
                </div>
                <div>
                    <div class="text-muted small">Active Staff</div>
                    <h4 class="fw-bold mb-0 text-success"><?= number_format($metrics['active']) ?></h4>
                    <small class="text-muted">Valid institutional contracts</small>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card gc-card shadow-sm h-100">
            <div class="card-body p-3 d-flex align-items-center gap-3">
                <div class="bg-warning-subtle text-warning p-3 rounded-3">
                    <i class="bi bi-arrow-left-right fs-3"></i>
                </div>
                <div>
                    <div class="text-muted small">Transfers Detected</div>
                    <h4 class="fw-bold mb-0 text-warning"><?= number_format($metrics['transfers']) ?></h4>
                    <small class="text-muted">Requires office review</small>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card gc-card shadow-sm h-100">
            <div class="card-body p-3 d-flex align-items-center gap-3">
                <div class="bg-info-subtle text-info p-3 rounded-3">
                    <i class="bi bi-building-check fs-3"></i>
                </div>
                <div>
                    <div class="text-muted small">Assigned Signatories</div>
                    <h4 class="fw-bold mb-0 text-info"><?= number_format($metrics['assigned']) ?></h4>
                    <small class="text-muted">Clearance office roles</small>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card gc-card shadow-sm mb-4">
    <div class="card-body p-3">
        <form method="GET" action="/admin/employees" class="row g-2 align-items-center">
            <div class="col-md-4">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Search by HR ID, name, position..." value="<?= htmlspecialchars($filters['search'], ENT_QUOTES, 'UTF-8') ?>">
                </div>
            </div>
            <div class="col-md-3">
                <select name="department" class="form-select form-select-sm">
                    <option value="">All Institutional Departments</option>
                    <?php foreach ($departments as $dept): ?>
                        <option value="<?= htmlspecialchars($dept, ENT_QUOTES, 'UTF-8') ?>" <?= $filters['department'] === $dept ? 'selected' : '' ?>>
                            <?= htmlspecialchars($dept, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    <option value="ACTIVE" <?= $filters['status'] === 'ACTIVE' ? 'selected' : '' ?>>Active Only</option>
                    <option value="INACTIVE" <?= $filters['status'] === 'INACTIVE' ? 'selected' : '' ?>>Inactive Only</option>
                </select>
            </div>
            <div class="col-md-2">
                <div class="form-check form-switch small">
                    <input class="form-check-input" type="checkbox" name="transfers" value="1" id="xferCheck" <?= $filters['transfers'] ? 'checked' : '' ?> onchange="this.form.submit()">
                    <label class="form-check-label fw-semibold" for="xferCheck">Transfers Only</label>
                </div>
            </div>
            <div class="col-md-1 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary w-100">Filter</button>
                <a href="/admin/employees" class="btn btn-sm btn-outline-secondary" title="Reset Filters"><i class="bi bi-x-lg"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- Employees Table -->
<div class="card gc-card shadow-sm mb-4">
    <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
        <h5 class="fw-bold mb-0 text-primary">
            <i class="bi bi-list-check me-2"></i>Authoritative Staff Records (<?= count($employees) ?>)
        </h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 120px;">HR ID</th>
                        <th>Staff Name & Contact</th>
                        <th>HR Department & Position</th>
                        <th>Status</th>
                        <th>Assigned Clearance Role</th>
                        <th class="text-end" style="width: 160px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($employees)): ?>
                        <tr><td colspan="6" class="text-center py-4 text-muted">No employees found matching the specified criteria.</td></tr>
                    <?php else: ?>
                        <?php foreach ($employees as $emp): ?>
                            <tr class="<?= $emp['department_transfer_flag'] ? 'table-warning' : '' ?>">
                                <td>
                                    <span class="badge bg-light text-dark font-monospace border">
                                        <?= htmlspecialchars($emp['hr_employee_id'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark"><?= htmlspecialchars($emp['full_name'], ENT_QUOTES, 'UTF-8') ?></div>
                                    <small class="text-muted"><?= htmlspecialchars($emp['email'] ?? '—', ENT_QUOTES, 'UTF-8') ?></small>
                                </td>
                                <td>
                                    <div class="fw-semibold text-primary"><?= htmlspecialchars($emp['department'], ENT_QUOTES, 'UTF-8') ?></div>
                                    <small class="text-secondary"><?= htmlspecialchars($emp['position'], ENT_QUOTES, 'UTF-8') ?></small>
                                    <?php if (!empty($emp['department_transfer_flag'])): ?>
                                        <div class="mt-1">
                                            <span class="badge bg-warning text-dark border border-warning">
                                                <i class="bi bi-exclamation-triangle-fill me-1"></i> Transferred from <?= htmlspecialchars($emp['previous_department'] ?? 'previous dept', ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($emp['employment_status'] === 'ACTIVE'): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">ACTIVE</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">INACTIVE</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($emp['linked_user_id'])): ?>
                                        <div class="d-flex align-items-center gap-1">
                                            <span class="badge bg-primary text-uppercase"><?= htmlspecialchars($emp['linked_role'] ?? 'staff', ENT_QUOTES, 'UTF-8') ?></span>
                                            <span class="small fw-semibold"><?= htmlspecialchars($emp['suggested_office_name'] ?? 'Office', ENT_QUOTES, 'UTF-8') ?></span>
                                        </div>
                                        <small class="text-muted d-block">Login: @<?= htmlspecialchars($emp['linked_username'], ENT_QUOTES, 'UTF-8') ?></small>
                                    <?php else: ?>
                                        <span class="badge bg-light text-muted border">Not Assigned</span>
                                        <?php if (!empty($emp['suggested_office_name'])): ?>
                                            <small class="text-muted d-block">Suggested: <?= htmlspecialchars($emp['suggested_office_name'], ENT_QUOTES, 'UTF-8') ?></small>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end gap-1">
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#assignModal<?= $emp['id'] ?>" title="Assign Clearance Office Role">
                                            <i class="bi bi-gear-fill"></i>
                                        </button>
                                        <form action="/admin/employees/<?= $emp['id'] ?>/toggle" method="POST" class="m-0 d-inline" onsubmit="return confirm('Change active status for this employee?');">
                                            <?= \App\Helpers\Csrf::field() ?>
                                            <button type="submit" class="btn btn-sm <?= $emp['employment_status'] === 'ACTIVE' ? 'btn-outline-danger' : 'btn-outline-success' ?>" title="<?= $emp['employment_status'] === 'ACTIVE' ? 'Suspend Account' : 'Activate Account' ?>">
                                                <i class="bi <?= $emp['employment_status'] === 'ACTIVE' ? 'bi-person-slash' : 'bi-person-check' ?>"></i>
                                            </button>
                                        </form>
                                    </div>

                                    <!-- Assign Role Modal -->
                                    <div class="modal fade text-start" id="assignModal<?= $emp['id'] ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <form action="/admin/employees/assign-role" method="POST" class="modal-content">
                                                <?= \App\Helpers\Csrf::field() ?>
                                                <input type="hidden" name="employee_id" value="<?= $emp['id'] ?>">
                                                <div class="modal-header">
                                                    <h5 class="modal-title fw-bold">Assign Clearance Signatory Role</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="p-3 bg-light rounded-3 mb-3">
                                                        <h6 class="fw-bold mb-1"><?= htmlspecialchars($emp['full_name'], ENT_QUOTES, 'UTF-8') ?></h6>
                                                        <div class="small text-muted font-monospace"><?= htmlspecialchars($emp['hr_employee_id'], ENT_QUOTES, 'UTF-8') ?> &bull; <?= htmlspecialchars($emp['position'], ENT_QUOTES, 'UTF-8') ?></div>
                                                        <div class="small text-primary fw-semibold"><?= htmlspecialchars($emp['department'], ENT_QUOTES, 'UTF-8') ?></div>
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold small">Clearance Office Assignment <span class="text-danger">*</span></label>
                                                        <select name="office_id" class="form-select" required>
                                                            <?php foreach ($offices as $office): ?>
                                                                <option value="<?= $office['id'] ?>" <?= ((int)($emp['suggested_office_id'] ?? 0) === (int)$office['id']) ? 'selected' : '' ?>>
                                                                    Step <?= $office['sequence_number'] ?>: <?= htmlspecialchars($office['name'], ENT_QUOTES, 'UTF-8') ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold small">Clearance System Application Role <span class="text-danger">*</span></label>
                                                        <select name="role" class="form-select" required>
                                                            <option value="office_staff" <?= ($emp['linked_role'] ?? '') === 'office_staff' ? 'selected' : '' ?>>Office Signatory Staff</option>
                                                            <option value="registrar" <?= ($emp['linked_role'] ?? '') === 'registrar' ? 'selected' : '' ?>>Registrar Office Officer</option>
                                                            <option value="admin" <?= ($emp['linked_role'] ?? '') === 'admin' ? 'selected' : '' ?>>Clearance Administrator</option>
                                                        </select>
                                                    </div>

                                                    <?php if (empty($emp['linked_user_id'])): ?>
                                                        <div class="mb-3">
                                                            <label class="form-label fw-semibold small">Create Portal Login Username <span class="text-danger">*</span></label>
                                                            <input type="text" name="username" class="form-control" required placeholder="e.g. <?= strtolower(explode(' ', $emp['full_name'])[0]) . '.' . strtolower(substr($emp['hr_employee_id'], -2)) ?>">
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label fw-semibold small">Initial Password <span class="text-danger">*</span></label>
                                                            <input type="password" name="password" class="form-control" required placeholder="Minimum 8 characters">
                                                        </div>
                                                    <?php else: ?>
                                                        <div class="alert alert-info py-2 small mb-0">
                                                            <i class="bi bi-info-circle me-1"></i> Employee already has an active login account (<strong>@<?= htmlspecialchars($emp['linked_username'], ENT_QUOTES, 'UTF-8') ?></strong>). Submitting will update their office and role assignments.
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-primary fw-semibold">Save Role Assignment</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Recent Sync History -->
<div class="card gc-card shadow-sm">
    <div class="card-header bg-white py-3 border-bottom">
        <h5 class="fw-bold mb-0 text-primary">
            <i class="bi bi-clock-history me-2"></i>Recent Employee Audit & Sync History
        </h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom mb-0 small">
                <thead>
                    <tr>
                        <th>Timestamp</th>
                        <th>HR ID</th>
                        <th>Action Type</th>
                        <th>Description</th>
                        <th>Performed By</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentSyncs)): ?>
                        <tr><td colspan="5" class="text-center py-3 text-muted">No employee sync events recorded yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recentSyncs as $sync): ?>
                            <tr>
                                <td><?= date('Y-m-d H:i:s', strtotime($sync['synced_at'])) ?></td>
                                <td class="font-monospace fw-semibold"><?= htmlspecialchars($sync['hr_employee_id'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($sync['change_type'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td><?= htmlspecialchars($sync['description'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($sync['performed_by'] ?? 'System Sync', ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
