<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h3 class="fw-bold text-primary mb-1">
            <i class="bi bi-person-plus-fill me-2"></i>Manual Employee Registration
        </h3>
        <p class="text-muted small mb-0">
            Directly register an authorized employee into the institutional HR roster with duplicate checking
        </p>
    </div>
    <a href="/admin/employees" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Back to Employee Directory
    </a>
</div>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card gc-card shadow-sm">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="fw-bold mb-0 text-primary">Employee Details</h5>
            </div>
            <div class="card-body p-4">
                <form action="/admin/employees/store" method="POST">
                    <?= \App\Helpers\Csrf::field() ?>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Official HR Employee ID <span class="text-danger">*</span></label>
                            <input type="text" name="hr_employee_id" class="form-control" required placeholder="e.g. EMP-GCA-18" value="<?= htmlspecialchars($_POST['hr_employee_id'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            <small class="text-muted">Unique identifier issued by Global College HR</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Full Legal Name <span class="text-danger">*</span></label>
                            <input type="text" name="full_name" class="form-control" required placeholder="e.g. Bekele Tolosa" value="<?= htmlspecialchars($_POST['full_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Institutional Email</label>
                            <input type="email" name="email" class="form-control" placeholder="e.g. bekele.t@globalcollege.edu.et" value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Phone Number</label>
                            <input type="tel" name="phone" class="form-control" placeholder="e.g. +251-91-100-2099" value="<?= htmlspecialchars($_POST['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Department / Unit <span class="text-danger">*</span></label>
                            <input type="text" name="department" class="form-control" required placeholder="e.g. Library Services" list="departmentList" value="<?= htmlspecialchars($_POST['department'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            <datalist id="departmentList">
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?= htmlspecialchars($dept, ENT_QUOTES, 'UTF-8') ?>">
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Official Job Position <span class="text-danger">*</span></label>
                            <input type="text" name="position" class="form-control" required placeholder="e.g. Assistant Librarian" value="<?= htmlspecialchars($_POST['position'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Employment Contract Type</label>
                            <select name="employment_type" class="form-select">
                                <option value="Permanent">Permanent</option>
                                <option value="Contract">Contract</option>
                                <option value="Seconded">Seconded</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Suggested Clearance Office</label>
                            <select name="suggested_office_id" class="form-select">
                                <option value="">None / General Staff</option>
                                <?php foreach ($offices as $office): ?>
                                    <option value="<?= $office['id'] ?>">
                                        Step <?= $office['sequence_number'] ?>: <?= htmlspecialchars($office['name'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="/admin/employees" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary fw-semibold px-4">Register Employee</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
