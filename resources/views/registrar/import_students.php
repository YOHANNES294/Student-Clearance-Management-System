<?php
use App\Helpers\Session;
$summary = Session::getFlash('import_summary');
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold text-primary mb-1"><?= __('import_students') ?></h3>
        <p class="text-muted small mb-0">Upload student records from a CSV spreadsheet to batch-provision student clearance credentials</p>
    </div>
    <a href="/registrar/students" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Back to Student Directory
    </a>
</div>

<?php if ($summary): ?>
    <div class="card gc-card mb-4 border-<?= empty($summary['errors']) ? 'success' : 'warning' ?> shadow-sm">
        <div class="card-header bg-white py-3 border-bottom">
            <h5 class="fw-bold mb-0 text-<?= empty($summary['errors']) ? 'success' : 'dark' ?>">
                <i class="bi <?= empty($summary['errors']) ? 'bi-check-circle-fill text-success' : 'bi-exclamation-triangle-fill text-warning' ?> me-2"></i>
                Import Execution Summary
            </h5>
        </div>
        <div class="card-body">
            <div class="d-flex gap-4 mb-3">
                <div>
                    <span class="text-muted small text-uppercase fw-bold">Records Created</span>
                    <h4 class="fw-bold text-success mb-0"><?= $summary['imported'] ?></h4>
                </div>
                <div>
                    <span class="text-muted small text-uppercase fw-bold">Skipped / Failed</span>
                    <h4 class="fw-bold text-danger mb-0"><?= count($summary['errors']) ?></h4>
                </div>
            </div>

            <?php if (!empty($summary['errors'])): ?>
                <h6 class="fw-bold text-danger mt-3">Import Issues Detected:</h6>
                <div class="alert alert-danger p-3 mb-0" style="max-height: 200px; overflow-y: auto;">
                    <ul class="mb-0 ps-3 small font-monospace">
                        <?php foreach ($summary['errors'] as $err): ?>
                            <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card gc-card shadow-sm h-100">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="fw-bold mb-0 text-primary"><i class="bi bi-upload me-2"></i>Upload CSV File</h5>
            </div>
            <div class="card-body p-4">
                <form action="/registrar/students/import" method="POST" enctype="multipart/form-data">
                    <?= \App\Helpers\Csrf::field() ?>

                    <div class="mb-4">
                        <label for="csv_file" class="form-label fw-semibold small">Choose CSV Spreadsheet</label>
                        <input type="file" name="csv_file" id="csv_file" class="form-control" accept=".csv" required>
                        <div class="form-text">File must be UTF-8 encoded with a valid .csv extension.</div>
                    </div>

                    <div class="p-3 bg-light rounded-3 mb-4 small text-secondary">
                        <h6 class="fw-bold text-dark"><i class="bi bi-info-circle text-primary me-1"></i>Automatic Account Provisioning:</h6>
                        <ul class="mb-0 ps-3">
                            <li>Each valid student receives an active institutional portal user.</li>
                            <li><strong>Username:</strong> The student ID code (e.g. <code>GC/1090/18</code>).</li>
                            <li><strong>Initial Password:</strong> <code>Student@12345</code>.</li>
                            <li>The student will be prompted to create their permanent password on first login.</li>
                        </ul>
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary py-2 fw-semibold">
                            <i class="bi bi-cloud-arrow-up-fill me-1"></i> Process Batch Import
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card gc-card shadow-sm h-100">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-primary"><i class="bi bi-filetype-csv me-2"></i>Required CSV Specification</h5>
                <a href="data:text/csv;charset=utf-8,student_id,full_name,email,phone,department_code,program,year_of_study,admission_year%0AGC/2001/18,Kebede%20Tadesse,kebede@student.globalcollege.edu.et,%2B251911999001,CS,Regular,4,2021%0AGC/2002/18,Meron%20Bekele,meron@student.globalcollege.edu.et,%2B251911999002,ACF,Regular,3,2022" download="sample_students_import.csv" class="btn btn-sm btn-outline-success">
                    <i class="bi bi-download me-1"></i> Sample CSV
                </a>
            </div>
            <div class="card-body p-4">
                <p class="text-muted small">Your CSV header row must include the following column names (order is flexible):</p>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered small">
                        <thead class="table-light">
                            <tr>
                                <th>Column Header</th>
                                <th>Required?</th>
                                <th>Example Value</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td><code>student_id</code></td><td><span class="badge bg-danger">Required</span></td><td>GC/1050/18</td></tr>
                            <tr><td><code>full_name</code></td><td><span class="badge bg-danger">Required</span></td><td>Alemayehu Mengistu</td></tr>
                            <tr><td><code>department_code</code></td><td><span class="badge bg-danger">Required</span></td><td>CS, ACF, MGT, BA</td></tr>
                            <tr><td><code>email</code></td><td>Optional</td><td>alemayehu@student.globalcollege.edu.et</td></tr>
                            <tr><td><code>phone</code></td><td>Optional</td><td>+251911223344</td></tr>
                            <tr><td><code>program</code></td><td>Optional</td><td>Regular, Extension, Weekend</td></tr>
                            <tr><td><code>year_of_study</code></td><td>Optional</td><td>1, 2, 3, 4</td></tr>
                            <tr><td><code>admission_year</code></td><td>Optional</td><td>2022</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
