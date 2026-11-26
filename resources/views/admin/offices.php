<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-primary mb-1">15 Clearance Offices</h3>
        <p class="text-muted small mb-0">The mandatory sequential clearance path and authorized staff signatories</p>
    </div>
</div>

<div class="card gc-card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom mb-0">
                <thead>
                    <tr>
                        <th style="width: 80px;">Seq #</th>
                        <th>Office Name</th>
                        <th>Code</th>
                        <th>Assigned Staff Member</th>
                        <th>Department Constraint</th>
                        <th class="text-end">Assign / Reassign</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($offices as $o): ?>
                        <tr>
                            <td>
                                <span class="badge bg-primary fs-6 px-2 py-1 rounded-circle"><?= $o['sequence_number'] ?></span>
                            </td>
                            <td>
                                <div class="fw-bold text-dark"><?= htmlspecialchars($o['name'], ENT_QUOTES, 'UTF-8') ?></div>
                                <small class="text-muted"><?= htmlspecialchars($o['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></small>
                            </td>
                            <td><span class="badge bg-light text-secondary font-monospace"><?= htmlspecialchars($o['code'], ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td>
                                <?php if (!empty($o['assigned_staff'])): ?>
                                    <div class="fw-semibold text-primary"><?= htmlspecialchars($o['assigned_staff'], ENT_QUOTES, 'UTF-8') ?></div>
                                    <small class="text-muted">@<?= htmlspecialchars($o['staff_username'], ENT_QUOTES, 'UTF-8') ?></small>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark"><i class="bi bi-exclamation-circle me-1"></i>Unassigned</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($o['sequence_number'] == 10): ?>
                                    <span class="badge bg-info-subtle text-info border border-info-subtle">
                                        <?= !empty($o['dept_name']) ? htmlspecialchars($o['dept_name'], ENT_QUOTES, 'UTF-8') : 'Restricted to Student Dept' ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted small">All Departments</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#assignModal<?= $o['id'] ?>">
                                    <i class="bi bi-pencil-square me-1"></i> Assign
                                </button>

                                <!-- Assign Modal -->
                                <div class="modal fade text-start" id="assignModal<?= $o['id'] ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header bg-primary text-white">
                                                <h6 class="modal-title fw-bold">Assign Staff to <?= htmlspecialchars($o['name'], ENT_QUOTES, 'UTF-8') ?> (Step <?= $o['sequence_number'] ?>)</h6>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                            </div>
                                            <form action="/admin/offices/assign" method="POST">
                                                <?= \App\Helpers\Csrf::field() ?>
                                                <input type="hidden" name="office_id" value="<?= $o['id'] ?>">
                                                <div class="modal-body p-4">
                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold small">Authorized Staff Member</label>
                                                        <select name="user_id" class="form-select" required>
                                                            <option value="">-- Choose Staff User --</option>
                                                            <?php foreach ($staffUsers as $su): ?>
                                                                <option value="<?= $su['id'] ?>">
                                                                    <?= htmlspecialchars($su['full_name'], ENT_QUOTES, 'UTF-8') ?> (@<?= htmlspecialchars($su['username'], ENT_QUOTES, 'UTF-8') ?>)
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>

                                                    <?php if ($o['sequence_number'] == 10): ?>
                                                        <div class="mb-3">
                                                            <label class="form-label fw-semibold small">Department Head Office Scope</label>
                                                            <select name="department_id" class="form-select" required>
                                                                <option value="">-- Select Department --</option>
                                                                <?php foreach ($departments as $d): ?>
                                                                    <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['name'], ENT_QUOTES, 'UTF-8') ?></option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                            <div class="form-text small">Department Heads only see students belonging to their own department.</div>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="modal-footer bg-light">
                                                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-primary btn-sm px-3">Confirm Assignment</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
