<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Services\Database;

echo "=== Running Institutional Integrations Database Migration ===" . PHP_EOL;

$db = Database::getConnection();
$driver = Database::getDriver();
echo "Target Driver: " . strtoupper($driver) . PHP_EOL;

// 1. Ensure student_id_number column exists on students table
try {
    if ($driver === 'sqlite') {
        $cols = $db->query("PRAGMA table_info(students)")->fetchAll(PDO::FETCH_ASSOC);
        $colNames = array_column($cols, 'name');
        if (!in_array('student_id_number', $colNames, true)) {
            $db->exec("ALTER TABLE students ADD COLUMN student_id_number TEXT NULL;");
            echo "Added student_id_number column to students table." . PHP_EOL;
        }
        if (in_array('student_id_code', $colNames, true)) {
            $db->exec("UPDATE students SET student_id_number = student_id_code WHERE student_id_number IS NULL OR student_id_number = '';");
        }
    } else {
        $db->exec("ALTER TABLE `students` ADD COLUMN IF NOT EXISTS `student_id_number` VARCHAR(50) NULL AFTER `student_id_code`;");
        $db->exec("UPDATE `students` SET `student_id_number` = `student_id_code` WHERE `student_id_number` IS NULL;");
    }
} catch (Throwable $e) {
    echo "Notice on students table column: " . $e->getMessage() . PHP_EOL;
}

// 2. Ensure hr_employee_id column on users table
try {
    if ($driver === 'sqlite') {
        $cols = $db->query("PRAGMA table_info(users)")->fetchAll(PDO::FETCH_ASSOC);
        $colNames = array_column($cols, 'name');
        if (!in_array('hr_employee_id', $colNames, true)) {
            $db->exec("ALTER TABLE users ADD COLUMN hr_employee_id TEXT NULL;");
            echo "Added hr_employee_id column to users table." . PHP_EOL;
        }
        if (!in_array('is_active', $colNames, true)) {
            $db->exec("ALTER TABLE users ADD COLUMN is_active INTEGER NOT NULL DEFAULT 1;");
            echo "Added is_active column to users table." . PHP_EOL;
        }
    } else {
        $db->exec("ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `hr_employee_id` VARCHAR(100) NULL AFTER `id`;");
        $db->exec("ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `is_active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `status`;");
    }
} catch (Throwable $e) {
    echo "Notice on users table column: " . $e->getMessage() . PHP_EOL;
}

// 3. Create Institutional Sources Table
$db->exec("
CREATE TABLE IF NOT EXISTS institutional_sources (
    id INTEGER PRIMARY KEY " . ($driver === 'sqlite' ? 'AUTOINCREMENT' : 'AUTO_INCREMENT') . ",
    code VARCHAR(50) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    category VARCHAR(50) NOT NULL,
    office_id INTEGER NULL,
    integration_type VARCHAR(50) NOT NULL DEFAULT 'INTERNAL_SERVICE',
    base_url VARCHAR(255) NULL,
    is_active INTEGER NOT NULL DEFAULT 1,
    status VARCHAR(50) NOT NULL DEFAULT 'HEALTHY',
    last_sync_at DATETIME NULL,
    last_error_at DATETIME NULL,
    last_error_message TEXT NULL,
    config_json TEXT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);
");
echo "Checked table: institutional_sources" . PHP_EOL;

// 4. Create Integration Connections Table
$db->exec("
CREATE TABLE IF NOT EXISTS integration_connections (
    id INTEGER PRIMARY KEY " . ($driver === 'sqlite' ? 'AUTOINCREMENT' : 'AUTO_INCREMENT') . ",
    source_id INTEGER NOT NULL,
    driver VARCHAR(50) NOT NULL DEFAULT 'mock_local',
    host VARCHAR(100) NULL,
    port VARCHAR(20) NULL,
    database_name VARCHAR(100) NULL,
    username VARCHAR(100) NULL,
    encrypted_credentials TEXT NULL,
    auth_type VARCHAR(50) DEFAULT 'BEARER_TOKEN',
    timeout_seconds INTEGER DEFAULT 10,
    retry_count INTEGER DEFAULT 3,
    is_read_only INTEGER DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (source_id) REFERENCES institutional_sources(id) ON DELETE CASCADE
);
");
echo "Checked table: integration_connections" . PHP_EOL;

// 5. Create Integration Sync Logs Table
$db->exec("
CREATE TABLE IF NOT EXISTS integration_sync_logs (
    id INTEGER PRIMARY KEY " . ($driver === 'sqlite' ? 'AUTOINCREMENT' : 'AUTO_INCREMENT') . ",
    source_id INTEGER NOT NULL,
    sync_type VARCHAR(50) NOT NULL,
    reference_id VARCHAR(100) NULL,
    triggered_by_user_id INTEGER NULL,
    status VARCHAR(50) NOT NULL DEFAULT 'SUCCESS',
    records_processed INTEGER DEFAULT 0,
    records_created INTEGER DEFAULT 0,
    records_updated INTEGER DEFAULT 0,
    duration_ms INTEGER DEFAULT 0,
    error_message TEXT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (source_id) REFERENCES institutional_sources(id) ON DELETE CASCADE
);
");
echo "Checked table: integration_sync_logs" . PHP_EOL;

// 6. Create Integration Error Logs Table
$db->exec("
CREATE TABLE IF NOT EXISTS integration_error_logs (
    id INTEGER PRIMARY KEY " . ($driver === 'sqlite' ? 'AUTOINCREMENT' : 'AUTO_INCREMENT') . ",
    source_id INTEGER NOT NULL,
    error_type VARCHAR(100) NOT NULL,
    message TEXT NOT NULL,
    context_json TEXT NULL,
    resolved INTEGER DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (source_id) REFERENCES institutional_sources(id) ON DELETE CASCADE
);
");
echo "Checked table: integration_error_logs" . PHP_EOL;

// 7. Create Student External References Table
$db->exec("
CREATE TABLE IF NOT EXISTS student_external_references (
    id INTEGER PRIMARY KEY " . ($driver === 'sqlite' ? 'AUTOINCREMENT' : 'AUTO_INCREMENT') . ",
    student_id INTEGER NOT NULL,
    source_id INTEGER NOT NULL,
    external_student_id VARCHAR(100) NOT NULL,
    external_academic_status VARCHAR(50) NULL,
    external_program VARCHAR(100) NULL,
    sync_status VARCHAR(50) DEFAULT 'SYNCED',
    last_synced_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (source_id) REFERENCES institutional_sources(id) ON DELETE CASCADE,
    UNIQUE (source_id, external_student_id)
);
");
echo "Checked table: student_external_references" . PHP_EOL;

// 8. Create Office Verification Snapshots Table
$db->exec("
CREATE TABLE IF NOT EXISTS office_verification_snapshots (
    id INTEGER PRIMARY KEY " . ($driver === 'sqlite' ? 'AUTOINCREMENT' : 'AUTO_INCREMENT') . ",
    clearance_request_id INTEGER NOT NULL,
    office_id INTEGER NOT NULL,
    source_id INTEGER NOT NULL,
    student_id_number VARCHAR(100) NOT NULL,
    verification_status VARCHAR(50) NOT NULL DEFAULT 'CLEAR',
    obligations_count INTEGER DEFAULT 0,
    summary_headline VARCHAR(255) NOT NULL,
    details_json TEXT NULL,
    source_system_name VARCHAR(150) NOT NULL,
    source_reference_code VARCHAR(100) NULL,
    last_sync_timestamp DATETIME DEFAULT CURRENT_TIMESTAMP,
    verified_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (clearance_request_id) REFERENCES clearance_requests(id) ON DELETE CASCADE,
    FOREIGN KEY (office_id) REFERENCES offices(id) ON DELETE CASCADE,
    FOREIGN KEY (source_id) REFERENCES institutional_sources(id) ON DELETE CASCADE,
    UNIQUE (clearance_request_id, office_id)
);
");
echo "Checked table: office_verification_snapshots" . PHP_EOL;

// 9. Create Office Source Record References Table
$db->exec("
CREATE TABLE IF NOT EXISTS office_source_record_references (
    id INTEGER PRIMARY KEY " . ($driver === 'sqlite' ? 'AUTOINCREMENT' : 'AUTO_INCREMENT') . ",
    snapshot_id INTEGER NOT NULL,
    record_type VARCHAR(50) NOT NULL,
    item_identifier VARCHAR(100) NOT NULL,
    item_title VARCHAR(255) NOT NULL,
    status VARCHAR(50) NOT NULL DEFAULT 'OUTSTANDING',
    obligation_amount DECIMAL(10,2) DEFAULT 0.00,
    issue_date DATE NULL,
    due_date DATE NULL,
    return_date DATE NULL,
    raw_payload_json TEXT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (snapshot_id) REFERENCES office_verification_snapshots(id) ON DELETE CASCADE
);
");
echo "Checked table: office_source_record_references" . PHP_EOL;

// 10. Create HR Employees Table
$db->exec("
CREATE TABLE IF NOT EXISTS hr_employees (
    id INTEGER PRIMARY KEY " . ($driver === 'sqlite' ? 'AUTOINCREMENT' : 'AUTO_INCREMENT') . ",
    hr_employee_id VARCHAR(100) NOT NULL UNIQUE,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NULL,
    phone VARCHAR(50) NULL,
    department VARCHAR(100) NOT NULL,
    position VARCHAR(100) NOT NULL,
    employment_type VARCHAR(50) DEFAULT 'Permanent',
    employment_status VARCHAR(50) DEFAULT 'ACTIVE',
    suggested_office_id INTEGER NULL,
    user_id INTEGER NULL,
    sync_status VARCHAR(50) DEFAULT 'SYNCED',
    department_transfer_flag INTEGER DEFAULT 0,
    previous_department VARCHAR(100) NULL,
    raw_hr_data TEXT NULL,
    last_synced_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (suggested_office_id) REFERENCES offices(id) ON DELETE SET NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);
");
echo "Checked table: hr_employees" . PHP_EOL;

// 11. Create Employee Sync History Table
$db->exec("
CREATE TABLE IF NOT EXISTS employee_sync_history (
    id INTEGER PRIMARY KEY " . ($driver === 'sqlite' ? 'AUTOINCREMENT' : 'AUTO_INCREMENT') . ",
    hr_employee_id VARCHAR(100) NOT NULL,
    change_type VARCHAR(50) NOT NULL,
    description TEXT NOT NULL,
    old_data_json TEXT NULL,
    new_data_json TEXT NULL,
    performed_by_user_id INTEGER NULL,
    synced_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (performed_by_user_id) REFERENCES users(id) ON DELETE SET NULL
);
");
echo "Checked table: employee_sync_history" . PHP_EOL;

// 12. Create Integration Health Checks Table
$db->exec("
CREATE TABLE IF NOT EXISTS integration_health_checks (
    id INTEGER PRIMARY KEY " . ($driver === 'sqlite' ? 'AUTOINCREMENT' : 'AUTO_INCREMENT') . ",
    source_id INTEGER NOT NULL,
    status VARCHAR(50) NOT NULL DEFAULT 'HEALTHY',
    response_time_ms INTEGER NOT NULL DEFAULT 0,
    message VARCHAR(255) NULL,
    checked_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (source_id) REFERENCES institutional_sources(id) ON DELETE CASCADE
);
");
echo "Checked table: integration_health_checks" . PHP_EOL;

// 13. Seed All 17 Institutional Sources
$sources = [
    [
        'code' => 'REGISTRAR_SIS',
        'name' => 'Registrar Student Information System (SIS)',
        'category' => 'REGISTRAR',
        'office_id' => null,
        'integration_type' => 'INTERNAL_SERVICE',
        'base_url' => 'https://sis.globalcollege.edu.et/api/v1',
    ],
    [
        'code' => 'HR_SYSTEM',
        'name' => 'Global College HR Management System (HRMS)',
        'category' => 'HR',
        'office_id' => null,
        'integration_type' => 'API',
        'base_url' => 'https://hrms.globalcollege.edu.et/api/v1',
    ],
    [
        'code' => 'OFFICE_RECORD_SYS',
        'name' => 'Student Enrollment & Document Records Archive',
        'category' => 'OFFICE',
        'office_id' => 1,
        'integration_type' => 'DATABASE',
        'base_url' => 'records.globalcollege.edu.et',
    ],
    [
        'code' => 'OFFICE_CASH_SYS',
        'name' => 'Cashier POS & Commercial Bank Verification System',
        'category' => 'OFFICE',
        'office_id' => 2,
        'integration_type' => 'API',
        'base_url' => 'https://cashier.globalcollege.edu.et/api/transactions',
    ],
    [
        'code' => 'OFFICE_GRADE_SYS',
        'name' => 'Registrar Grade & Modular Credit Database',
        'category' => 'OFFICE',
        'office_id' => 3,
        'integration_type' => 'DATABASE',
        'base_url' => 'grades.globalcollege.edu.et',
    ],
    [
        'code' => 'OFFICE_FINANCE_SYS',
        'name' => 'Student Tuition & Accounts Receivable ERP',
        'category' => 'OFFICE',
        'office_id' => 4,
        'integration_type' => 'API',
        'base_url' => 'https://finance.globalcollege.edu.et/api/v2/student-balances',
    ],
    [
        'code' => 'OFFICE_FINANCE_HEAD_SYS',
        'name' => 'Finance Executive Audit Sign-off Platform',
        'category' => 'OFFICE',
        'office_id' => 5,
        'integration_type' => 'INTERNAL_SERVICE',
        'base_url' => 'finance-head.globalcollege.edu.et',
    ],
    [
        'code' => 'OFFICE_ADMIN_FINANCE_SYS',
        'name' => 'Institutional Assets & Administrative Property Registry',
        'category' => 'OFFICE',
        'office_id' => 6,
        'integration_type' => 'DATABASE',
        'base_url' => 'assets.globalcollege.edu.et',
    ],
    [
        'code' => 'OFFICE_LIBRARY_SYS',
        'name' => 'Global College Library Management System',
        'category' => 'OFFICE',
        'office_id' => 7,
        'integration_type' => 'DATABASE',
        'base_url' => 'c:/Users/Yoni/Documents/Repository Project/Lybrary-Management-System',
    ],
    [
        'code' => 'OFFICE_STORE_SYS',
        'name' => 'General Store & Campus Equipment Inventory System',
        'category' => 'OFFICE',
        'office_id' => 8,
        'integration_type' => 'DATABASE',
        'base_url' => 'store.globalcollege.edu.et',
    ],
    [
        'code' => 'OFFICE_HR_STUDENT_SYS',
        'name' => 'HR Work-Study & Student Employment Register',
        'category' => 'OFFICE',
        'office_id' => 9,
        'integration_type' => 'API',
        'base_url' => 'https://hrms.globalcollege.edu.et/api/v1/work-study',
    ],
    [
        'code' => 'OFFICE_DEPT_SYS',
        'name' => 'Department Academic & Laboratory Clearance Portal',
        'category' => 'OFFICE',
        'office_id' => 10,
        'integration_type' => 'INTERNAL_SERVICE',
        'base_url' => 'departments.globalcollege.edu.et',
    ],
    [
        'code' => 'OFFICE_ACADEMIC_VP_SYS',
        'name' => 'Academic Vice President Executive Review System',
        'category' => 'OFFICE',
        'office_id' => 11,
        'integration_type' => 'INTERNAL_SERVICE',
        'base_url' => 'avp.globalcollege.edu.et',
    ],
    [
        'code' => 'OFFICE_LEGAL_SYS',
        'name' => 'Legal Affairs & Confidential Disciplinary Records',
        'category' => 'OFFICE',
        'office_id' => 12,
        'integration_type' => 'DATABASE',
        'base_url' => 'legal.globalcollege.edu.et',
    ],
    [
        'code' => 'OFFICE_STUDENT_SUPPORT_SYS',
        'name' => 'Student Affairs & Hostel Key Inventory System',
        'category' => 'OFFICE',
        'office_id' => 13,
        'integration_type' => 'DATABASE',
        'base_url' => 'hostel.globalcollege.edu.et',
    ],
    [
        'code' => 'OFFICE_PRESIDENT_SYS',
        'name' => 'College President Executive Clearance Registry',
        'category' => 'OFFICE',
        'office_id' => 14,
        'integration_type' => 'INTERNAL_SERVICE',
        'base_url' => 'president.globalcollege.edu.et',
    ],
    [
        'code' => 'OFFICE_REGISTRAR_HEAD_SYS',
        'name' => 'Registrar Final Clearance Verification Endpoint',
        'category' => 'OFFICE',
        'office_id' => 15,
        'integration_type' => 'INTERNAL_SERVICE',
        'base_url' => 'registrar.globalcollege.edu.et',
    ],
];

$insStmt = $db->prepare("
    INSERT INTO institutional_sources (code, name, category, office_id, integration_type, base_url, is_active, status, last_sync_at)
    VALUES (:code, :name, :category, :office_id, :integration_type, :base_url, 1, 'HEALTHY', CURRENT_TIMESTAMP)
");

$connStmt = $db->prepare("
    INSERT INTO integration_connections (source_id, driver, host, database_name, username, auth_type, is_read_only)
    VALUES (:source_id, :driver, :host, :database_name, :username, :auth_type, 1)
");

$findStmt = $db->prepare("SELECT id FROM institutional_sources WHERE code = :code");

foreach ($sources as $s) {
    $findStmt->execute([':code' => $s['code']]);
    $existing = $findStmt->fetch(PDO::FETCH_ASSOC);
    if (!$existing) {
        $insStmt->execute([
            ':code' => $s['code'],
            ':name' => $s['name'],
            ':category' => $s['category'],
            ':office_id' => $s['office_id'],
            ':integration_type' => $s['integration_type'],
            ':base_url' => $s['base_url'],
        ]);
        $sourceId = (int)$db->lastInsertId();
        echo "Seeded source: {$s['name']} (ID: {$sourceId})" . PHP_EOL;

        // Add default connection
        $connStmt->execute([
            ':source_id' => $sourceId,
            ':driver' => strtolower($s['integration_type']) === 'api' ? 'http_rest' : 'database',
            ':host' => parse_url($s['base_url'], PHP_URL_HOST) ?? $s['base_url'],
            ':database_name' => strtolower($s['code']),
            ':username' => 'readonly_' . strtolower(substr($s['code'], 0, 10)),
            ':auth_type' => 'BEARER_TOKEN',
        ]);
    }
}

// 14. Seed sample HR Employees from HR System
$hrSeedEmployees = [
    [
        'hr_employee_id' => 'EMP/2026/0101',
        'full_name' => 'Dr. Birhanu Mengesha',
        'email' => 'birhanu.m@globalcollege.edu.et',
        'phone' => '+251-911-234567',
        'department' => 'Academic Affairs',
        'position' => 'College President',
        'employment_type' => 'Permanent',
        'employment_status' => 'ACTIVE',
        'suggested_office_id' => 14,
    ],
    [
        'hr_employee_id' => 'EMP/2026/0102',
        'full_name' => 'Teshale K. Gemechu',
        'email' => 'teshale.k@globalcollege.edu.et',
        'phone' => '+251-911-345678',
        'department' => 'Registrar Office',
        'position' => 'Registrar Office Head',
        'employment_type' => 'Permanent',
        'employment_status' => 'ACTIVE',
        'suggested_office_id' => 15,
    ],
    [
        'hr_employee_id' => 'EMP/2026/0103',
        'full_name' => 'Almaz Tefera',
        'email' => 'almaz.t@globalcollege.edu.et',
        'phone' => '+251-911-456789',
        'department' => 'Library Services',
        'position' => 'Library Chief',
        'employment_type' => 'Permanent',
        'employment_status' => 'ACTIVE',
        'suggested_office_id' => 7,
    ],
    [
        'hr_employee_id' => 'EMP/2026/0104',
        'full_name' => 'Kebede Wakjira',
        'email' => 'kebede.w@globalcollege.edu.et',
        'phone' => '+251-911-567890',
        'department' => 'Finance & Accounting',
        'position' => 'Finance Accountant',
        'employment_type' => 'Permanent',
        'employment_status' => 'ACTIVE',
        'suggested_office_id' => 4,
    ],
    [
        'hr_employee_id' => 'EMP/2026/0105',
        'full_name' => 'Chaltu Dibaba',
        'email' => 'chaltu.d@globalcollege.edu.et',
        'phone' => '+251-911-678901',
        'department' => 'Finance & Accounting',
        'position' => 'Finance Head',
        'employment_type' => 'Permanent',
        'employment_status' => 'ACTIVE',
        'suggested_office_id' => 5,
    ],
    [
        'hr_employee_id' => 'EMP/2026/0106',
        'full_name' => 'Marta Bekele',
        'email' => 'marta.b@globalcollege.edu.et',
        'phone' => '+251-911-789012',
        'department' => 'Finance & Accounting',
        'position' => 'Cash Officer',
        'employment_type' => 'Permanent',
        'employment_status' => 'ACTIVE',
        'suggested_office_id' => 2,
    ],
    [
        'hr_employee_id' => 'EMP/2026/0107',
        'full_name' => 'Dawit Haile',
        'email' => 'dawit.h@globalcollege.edu.et',
        'phone' => '+251-911-890123',
        'department' => 'Registrar Office',
        'position' => 'Record Office Clerk',
        'employment_type' => 'Permanent',
        'employment_status' => 'ACTIVE',
        'suggested_office_id' => 1,
    ],
    [
        'hr_employee_id' => 'EMP/2026/0108',
        'full_name' => 'Girma Fikadu',
        'email' => 'girma.f@globalcollege.edu.et',
        'phone' => '+251-911-901234',
        'department' => 'General Services & Store',
        'position' => 'Store Keeper',
        'employment_type' => 'Permanent',
        'employment_status' => 'ACTIVE',
        'suggested_office_id' => 8,
    ],
    [
        'hr_employee_id' => 'EMP/2026/0109',
        'full_name' => 'Helen Tadesse',
        'email' => 'helen.t@globalcollege.edu.et',
        'phone' => '+251-911-012345',
        'department' => 'Human Resources',
        'position' => 'HR Specialist',
        'employment_type' => 'Permanent',
        'employment_status' => 'ACTIVE',
        'suggested_office_id' => 9,
    ],
    [
        'hr_employee_id' => 'EMP/2026/0110',
        'full_name' => 'Dr. Zelalem Dagne',
        'email' => 'zelalem.d@globalcollege.edu.et',
        'phone' => '+251-912-123456',
        'department' => 'Computer Science',
        'position' => 'Department Head',
        'employment_type' => 'Academic',
        'employment_status' => 'ACTIVE',
        'suggested_office_id' => 10,
    ],
    [
        'hr_employee_id' => 'EMP/2026/0111',
        'full_name' => 'Dr. Fanta Gutema',
        'email' => 'fanta.g@globalcollege.edu.et',
        'phone' => '+251-912-234567',
        'department' => 'Academic Affairs',
        'position' => 'Academic Vice President',
        'employment_type' => 'Academic',
        'employment_status' => 'ACTIVE',
        'suggested_office_id' => 11,
    ],
    [
        'hr_employee_id' => 'EMP/2026/0112',
        'full_name' => 'Ato Negash Kumsa',
        'email' => 'negash.k@globalcollege.edu.et',
        'phone' => '+251-912-345678',
        'department' => 'Legal Affairs',
        'position' => 'Legal Officer',
        'employment_type' => 'Permanent',
        'employment_status' => 'ACTIVE',
        'suggested_office_id' => 12,
    ],
    [
        'hr_employee_id' => 'EMP/2026/0113',
        'full_name' => 'Sr. Aster Dejene',
        'email' => 'aster.d@globalcollege.edu.et',
        'phone' => '+251-912-456789',
        'department' => 'Student Affairs',
        'position' => 'Student Support Officer',
        'employment_type' => 'Permanent',
        'employment_status' => 'ACTIVE',
        'suggested_office_id' => 13,
    ],
    [
        'hr_employee_id' => 'EMP/2026/0114',
        'full_name' => 'Ato Bekele Tolera',
        'email' => 'bekele.t@globalcollege.edu.et',
        'phone' => '+251-912-567890',
        'department' => 'Registrar Office',
        'position' => 'Registrar Grade Encoder',
        'employment_type' => 'Permanent',
        'employment_status' => 'ACTIVE',
        'suggested_office_id' => 3,
    ],
    [
        'hr_employee_id' => 'EMP/2026/0115',
        'full_name' => 'Ato Daniel Zewdu',
        'email' => 'daniel.z@globalcollege.edu.et',
        'phone' => '+251-912-678901',
        'department' => 'Administration & Finance',
        'position' => 'Admin & Finance Officer',
        'employment_type' => 'Permanent',
        'employment_status' => 'ACTIVE',
        'suggested_office_id' => 6,
    ],
    [
        'hr_employee_id' => 'EMP/2026/0116',
        'full_name' => 'Sara Alemayehu',
        'email' => 'sara.a@globalcollege.edu.et',
        'phone' => '+251-912-789012',
        'department' => 'Library Services',
        'position' => 'Assistant Librarian',
        'employment_type' => 'Contract',
        'employment_status' => 'ACTIVE',
        'suggested_office_id' => 7,
    ],
    [
        'hr_employee_id' => 'EMP/2026/0117',
        'full_name' => 'Yohannes Getachew',
        'email' => 'yohannes.g@globalcollege.edu.et',
        'phone' => '+251-912-890123',
        'department' => 'Information Technology',
        'position' => 'System Administrator',
        'employment_type' => 'Permanent',
        'employment_status' => 'ACTIVE',
        'suggested_office_id' => null,
    ],
];

$hrFindStmt = $db->prepare("SELECT id FROM hr_employees WHERE hr_employee_id = :id");
$hrInsStmt = $db->prepare("
    INSERT INTO hr_employees (hr_employee_id, full_name, email, phone, department, position, employment_type, employment_status, suggested_office_id, sync_status, last_synced_at)
    VALUES (:hr_employee_id, :full_name, :email, :phone, :department, :position, :employment_type, :employment_status, :suggested_office_id, 'SYNCED', CURRENT_TIMESTAMP)
");

foreach ($hrSeedEmployees as $emp) {
    $hrFindStmt->execute([':id' => $emp['hr_employee_id']]);
    if (!$hrFindStmt->fetch()) {
        $hrInsStmt->execute([
            ':hr_employee_id' => $emp['hr_employee_id'],
            ':full_name' => $emp['full_name'],
            ':email' => $emp['email'],
            ':phone' => $emp['phone'],
            ':department' => $emp['department'],
            ':position' => $emp['position'],
            ':employment_type' => $emp['employment_type'],
            ':employment_status' => $emp['employment_status'],
            ':suggested_office_id' => $emp['suggested_office_id'],
        ]);
        echo "Seeded HR Employee: {$emp['hr_employee_id']} - {$emp['full_name']}" . PHP_EOL;
    }
}

echo "=== Institutional Integrations Migration Completed Successfully! ===" . PHP_EOL;
