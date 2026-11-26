<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-primary mb-1"><?= __('students') ?></h3>
        <p class="text-muted small mb-0">Registered Global College students eligible for academic and institutional clearance</p>
    </div>
    <div class="d-flex gap-2">
        <a href="/registrar/students/import" class="btn btn-outline-primary">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Import CSV
        </a>
    </div>
</div>

<!-- Filters -->
<div class="card gc-card mb-4 p-3 shadow-sm">
    <form action="/registrar/students" method="GET" class="row g-2 align-items-center">
        <div class="col-md-6">
            <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                <input type="text" name="search" class="form-control" placeholder="Search by Student ID, student name, or email..." value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
            </div>
        </div>
        <div class="col-md-3">
            <select name="department_id" class="form-select">
                <option value="0">-- All Departments --</option>
                <?php foreach ($departments as $d): ?>
                    <option value="<?= $d['id'] ?>" <?= $deptFilter == $d['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($d['name'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1"><?= __('filter') ?></button>
            <a href="/registrar/students" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>
</div>

<!-- Students Directory Table -->
<div class="card gc-card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom mb-0">
                <thead>
                    <tr>
                        <th>Student ID Code</th>
                        <th>Student Full Name</th>
                        <th>Department</th>
                        <th>Program</th>
                        <th>Year</th>
                        <th>Admission</th>
                        <th>Contact</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($students)): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">No student records found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($students as $s): ?>
                            <tr>
                                <td>
                                    <span class="badge bg-primary-subtle text-primary font-monospace fw-bold fs-6">
                                        <?= htmlspecialchars($s['student_id_code'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td class="fw-semibold text-dark"><?= htmlspecialchars($s['full_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <span class="fw-medium"><?= htmlspecialchars($s['department_name'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <small class="text-muted d-block"><?= htmlspecialchars($s['department_code'], ENT_QUOTES, 'UTF-8') ?></small>
                                </td>
                                <td><span class="badge bg-light text-dark"><?= htmlspecialchars($s['program'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td>Year <?= $s['year_of_study'] ?></td>
                                <td class="text-muted"><?= $s['admission_year'] ?></td>
                                <td class="small">
                                    <div><?= htmlspecialchars($s['email'] ?? '—', ENT_QUOTES, 'UTF-8') ?></div>
                                    <div class="text-muted"><?= htmlspecialchars($s['phone'] ?? '—', ENT_QUOTES, 'UTF-8') ?></div>
                                </td>
                                <td>
                                    <?php if ($s['is_active']): ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Inactive</span>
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
