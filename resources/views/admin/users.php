<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-primary mb-1">User Management</h3>
        <p class="text-muted small mb-0">Create, configure, and manage institutional user accounts and roles</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createUserModal">
        <i class="bi bi-person-plus-fill me-1"></i> Add New User
    </button>
</div>

<!-- Filters -->
<div class="card gc-card mb-4 p-3 shadow-sm">
    <form action="/admin/users" method="GET" class="row g-2 align-items-center">
        <div class="col-md-6">
            <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                <input type="text" name="search" class="form-control" placeholder="Search by username, full name, email, or Student ID..." value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
            </div>
        </div>
        <div class="col-md-3">
            <select name="role" class="form-select">
                <option value="">-- All Roles --</option>
                <option value="student" <?= $roleFilter === 'student' ? 'selected' : '' ?>>Student</option>
                <option value="office_staff" <?= $roleFilter === 'office_staff' ? 'selected' : '' ?>>Office Staff</option>
                <option value="registrar" <?= $roleFilter === 'registrar' ? 'selected' : '' ?>>Registrar</option>
                <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Administrator</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1">Filter</button>
            <a href="/admin/users" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>
</div>

<!-- Users Table -->
<div class="card gc-card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom mb-0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>User / Student ID</th>
                        <th>Full Name</th>
                        <th>Role</th>
                        <th>Email / Phone</th>
                        <th>Department / Office</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">No users found matching search criteria.</td></tr>
                    <?php else: ?>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td>#<?= $u['id'] ?></td>
                                <td>
                                    <span class="fw-bold text-primary font-monospace"><?= htmlspecialchars($u['username'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php if (!empty($u['student_id_code'])): ?>
                                        <div class="small text-muted font-monospace"><?= htmlspecialchars($u['student_id_code'], ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="fw-medium"><?= htmlspecialchars($u['full_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <span class="badge bg-secondary text-uppercase" style="font-size: 0.72rem;">
                                        <?= str_replace('_', ' ', htmlspecialchars($u['role'], ENT_QUOTES, 'UTF-8')) ?>
                                    </span>
                                </td>
                                <td class="small">
                                    <div><?= htmlspecialchars($u['email'] ?? '—', ENT_QUOTES, 'UTF-8') ?></div>
                                    <div class="text-muted"><?= htmlspecialchars($u['phone'] ?? '—', ENT_QUOTES, 'UTF-8') ?></div>
                                </td>
                                <td class="small">
                                    <?= htmlspecialchars($u['assigned_office'] ?: ($u['department_name'] ?: 'General'), ENT_QUOTES, 'UTF-8') ?>
                                </td>
                                <td>
                                    <?php if ($u['is_active']): ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Deactivated</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <form action="/admin/users/<?= $u['id'] ?>/toggle" method="POST" class="d-inline" onsubmit="return confirm('Change active status for this user?');">
                                        <?= \App\Helpers\Csrf::field() ?>
                                        <button type="submit" class="btn btn-sm <?= $u['is_active'] ? 'btn-outline-danger' : 'btn-outline-success' ?>" title="Toggle Status">
                                            <i class="bi <?= $u['is_active'] ? 'bi-person-x' : 'bi-person-check' ?>"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Create User Modal -->
<div class="modal fade" id="createUserModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-person-plus-fill me-2"></i>Create New User Account</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="/admin/users" method="POST">
                <?= \App\Helpers\Csrf::field() ?>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Username <span class="text-danger">*</span></label>
                            <input type="text" name="username" class="form-control" required placeholder="e.g. staff_new or GC/1099/18">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="full_name" class="form-control" required placeholder="Full Name">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Email Address</label>
                            <input type="email" name="email" class="form-control" placeholder="user@globalcollege.edu.et">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Phone Number</label>
                            <input type="text" name="phone" class="form-control" placeholder="+251 9...">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Role <span class="text-danger">*</span></label>
                            <select name="role" id="userRoleSelect" class="form-select" required onchange="handleRoleChange(this.value)">
                                <option value="office_staff">Office Staff (Signer)</option>
                                <option value="student">Student</option>
                                <option value="registrar">Registrar</option>
                                <option value="admin">Administrator</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Initial Password <span class="text-danger">*</span></label>
                            <input type="password" name="password" class="form-control" required minlength="8" value="Staff@12345">
                        </div>

                        <!-- Office Staff Specific fields -->
                        <div class="col-md-6" id="officeSelectGroup">
                            <label class="form-label fw-semibold small">Assign to Clearance Office</label>
                            <select name="office_id" class="form-select">
                                <option value="">-- Select Office --</option>
                                <?php foreach ($offices as $o): ?>
                                    <option value="<?= $o['id'] ?>">#<?= $o['sequence_number'] ?> - <?= htmlspecialchars($o['name'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6" id="deptSelectGroup">
                            <label class="form-label fw-semibold small">Department (If Dept Head)</label>
                            <select name="department_id" class="form-select">
                                <option value="">-- Select Department --</option>
                                <?php foreach ($departments as $d): ?>
                                    <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['name'], ENT_QUOTES, 'UTF-8') ?> (<?= $d['code'] ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4 fw-semibold">Create Account</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function handleRoleChange(role) {
    const officeGroup = document.getElementById('officeSelectGroup');
    const deptGroup = document.getElementById('deptSelectGroup');
    if (role === 'office_staff') {
        officeGroup.style.display = 'block';
        deptGroup.style.display = 'block';
    } else {
        officeGroup.style.display = 'none';
        deptGroup.style.display = 'none';
    }
}
</script>
