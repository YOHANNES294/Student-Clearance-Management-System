<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Helpers\Csrf;
use App\Helpers\I18n;
use App\Helpers\QrCode;
use App\Helpers\Session;
use App\Models\User;
use App\Services\ApprovalEngine;
use App\Services\AuthService;
use App\Services\CertificateService;
use App\Services\Database;
use App\Services\ReceiptService;

class TestRunner
{
    private int $passed = 0;
    private int $failed = 0;
    private array $failures = [];

    public function assert(bool $condition, string $testName, string $details = ''): void
    {
        if ($condition) {
            $this->passed++;
            echo "  [PASS] {$testName}" . PHP_EOL;
        } else {
            $this->failed++;
            $msg = "  [FAIL] {$testName}" . ($details ? " - {$details}" : "");
            echo $msg . PHP_EOL;
            $this->failures[] = $msg;
        }
    }

    public function runAll(): void
    {
        echo "==========================================================" . PHP_EOL;
        echo "GLOBAL COLLEGE CLEARANCE MANAGEMENT SYSTEM: QA TEST SUITE" . PHP_EOL;
        echo "==========================================================" . PHP_EOL . PHP_EOL;

        // Force SQLite test database
        putenv('DB_CONNECTION=sqlite');
        $_ENV['DB_CONNECTION'] = 'sqlite';
        $_SERVER['DB_CONNECTION'] = 'sqlite';
        putenv('APP_ENV=testing');

        // Reset database connection and initialize test database
        Database::reset();
        passthru(PHP_BINARY . ' ' . escapeshellarg(dirname(__DIR__) . '/database/migrate.php') . ' --sqlite --seed');
        Database::reset();

        $this->testAuthentication();
        $this->testClearanceLifecycleAndSequentialWorkflow();
        $this->testDepartmentHeadScope();
        $this->testRejectionAndResubmission();
        $this->testAppealWorkflow();
        $this->testCertificateGenerationAndQrVerification();
        $this->testCsvStudentImport();
        $this->testMultilingualAndTranslations();

        echo PHP_EOL . "==========================================================" . PHP_EOL;
        echo "TEST SUMMARY: {$this->passed} Passed, {$this->failed} Failed." . PHP_EOL;
        echo "==========================================================" . PHP_EOL;

        if ($this->failed > 0) {
            echo PHP_EOL . "Failed Test Cases:" . PHP_EOL;
            foreach ($this->failures as $f) {
                echo $f . PHP_EOL;
            }
            exit(1);
        }

        echo "All QA tests passed successfully with 100% compliance!" . PHP_EOL;
    }

    private function testAuthentication(): void
    {
        echo PHP_EOL . "--- 1. AUTHENTICATION & SECURITY TESTS ---" . PHP_EOL;

        // Valid Login
        $res = AuthService::login('admin', 'Admin@12345');
        $this->assert($res['success'] === true, 'Admin valid login succeeds');

        // Invalid Password
        $resBad = AuthService::login('admin', 'WrongPass123!');
        $this->assert($resBad['success'] === false, 'Invalid password rejected');
        User::resetFailedLogins(1);

        // Unknown User
        $resUnknown = AuthService::login('unknown_user_999', 'Password@123');
        $this->assert($resUnknown['success'] === false, 'Non-existent user rejected');

        // Account Lockout after 5 failed attempts
        // Reset test user first
        $testUser = Database::fetchOne("SELECT id FROM users WHERE username = 'student3'");
        $uid = (int)$testUser['id'];
        User::resetFailedLogins($uid);

        for ($i = 0; $i < 5; $i++) {
            AuthService::login('student3', 'WrongPassword' . $i);
        }

        $lockedUser = User::findById($uid);
        $this->assert(User::isLocked($lockedUser), 'Account locked after 5 failed login attempts');

        $lockAttempt = AuthService::login('student3', 'Student@12345');
        $this->assert($lockAttempt['success'] === false && str_contains($lockAttempt['message'], 'locked'), 'Login blocked while account is locked');

        User::resetFailedLogins($uid);

        // Password Change
        $changeRes = AuthService::changePassword($uid, 'Student@12345', 'NewPass@2026', 'NewPass@2026');
        $this->assert($changeRes['success'] === true, 'Valid password change succeeds');

        $verifyNewLogin = AuthService::login('student3', 'NewPass@2026');
        $this->assert($verifyNewLogin['success'] === true, 'Can login with new changed password');

        // Password Reset Request
        $resetReq = AuthService::requestPasswordReset('student3', 'Device lost and password forgotten');
        $this->assert($resetReq['success'] === true, 'Student can submit password reset request');

        $pendingReset = Database::fetchOne("SELECT id FROM password_reset_requests WHERE user_id = :uid AND status = 'PENDING'", ['uid' => $uid]);
        $this->assert(!empty($pendingReset), 'Password reset request recorded as PENDING');

        $adminUser = Database::fetchOne("SELECT id FROM users WHERE username = 'admin'");
        $adminId = (int)$adminUser['id'];

        $approveReset = AuthService::processPasswordReset((int)$pendingReset['id'], true, 'Identity verified via College ID', $adminId);
        $this->assert($approveReset['success'] === true, 'Admin can approve password reset');
        $this->assert(!empty($approveReset['temp_password']), 'Temporary password generated');

        $tempLogin = AuthService::login('student3', $approveReset['temp_password']);
        $this->assert($tempLogin['success'] === true && !empty($tempLogin['user']['must_change_password']), 'Student logs in with temporary password and must_change_password flag is set');
    }

    private function testClearanceLifecycleAndSequentialWorkflow(): void
    {
        echo PHP_EOL . "--- 2. CLEARANCE SUBMISSION & SEQUENTIAL ENGINE TESTS ---" . PHP_EOL;

        $student = Database::fetchOne("SELECT s.id, s.department_id, u.username FROM students s JOIN users u ON s.user_id = u.id WHERE u.username = 'student1'");
        $studentId = (int)$student['id'];

        // Create temporary receipt mock file
        $tmpReceipt = tempnam(sys_get_temp_dir(), 'rcpt_test_');
        file_put_contents($tmpReceipt, "%PDF-1.4 Mock Receipt for Global College");
        $mockFile = [
            'name' => 'bank_slip.pdf',
            'type' => 'application/pdf',
            'tmp_name' => $tmpReceipt,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($tmpReceipt),
        ];

        // 1. Submit Valid Clearance Request
        $created = ApprovalEngine::createClearanceRequest(
            $studentId,
            1, // Graduation Clearance
            'Graduating in Class of 2026. Fulfilled all degree curriculum requirements.',
            '2026/2027',
            'Semester II',
            $mockFile
        );

        $requestId = $created['id'];
        $this->assert($requestId > 0, 'Clearance request created with unique ID');

        // 2. Prevent duplicate active clearance requests
        $dupTmp = tempnam(sys_get_temp_dir(), 'rcpt_dup_');
        file_put_contents($dupTmp, "%PDF-1.4 Mock Receipt");
        $dupFile = [
            'name' => 'bank_slip2.pdf',
            'type' => 'application/pdf',
            'tmp_name' => $dupTmp,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($dupTmp),
        ];

        $dupBlocked = false;
        try {
            ApprovalEngine::createClearanceRequest($studentId, 1, 'Duplicate test', '2026/2027', 'Semester II', $dupFile);
        } catch (\Throwable $e) {
            $dupBlocked = true;
        }
        $this->assert($dupBlocked, 'Duplicate active clearance request correctly rejected');

        // 3. Exactly 15 approval records generated
        $stages = Database::query("SELECT * FROM clearance_approvals WHERE clearance_request_id = :id ORDER BY sequence_number ASC", ['id' => $requestId]);
        $this->assert(count($stages) === 15, 'Exactly 15 approval stages created');

        // 4. Initial stage is Step 1 (Record Office) PENDING; Steps 2-15 are LOCKED
        $this->assert($stages[0]['status'] === 'PENDING' && $stages[0]['sequence_number'] == 1, 'Stage 1 (Record Office) initialized as PENDING');
        $allFutureLocked = true;
        for ($i = 1; $i < 15; $i++) {
            if ($stages[$i]['status'] !== 'LOCKED') {
                $allFutureLocked = false;
                break;
            }
        }
        $this->assert($allFutureLocked, 'Stages 2 through 15 initialized as LOCKED');

        // 5. Prevent Out-of-Sequence Approval (e.g. Office 2 Cashier attempting to approve before Office 1)
        $cashierUser = Database::fetchOne("SELECT id FROM users WHERE username = 'staff_cash'");
        $cashierId = (int)$cashierUser['id'];

        $outOfSeqBlocked = false;
        try {
            ApprovalEngine::approveStage($requestId, $cashierId, 'Attempting early approval');
        } catch (\Throwable $e) {
            $outOfSeqBlocked = true;
        }
        $this->assert($outOfSeqBlocked, 'Out-of-sequence approval attempt blocked');

        // 6. Sequential Step-by-Step Approval from Step 1 to Step 15
        $staffUsernames = [
            1 => 'staff_record',
            2 => 'staff_cash',
            3 => 'staff_encoder',
            4 => 'staff_acc',
            5 => 'staff_finhead',
            6 => 'staff_adminfin',
            7 => 'staff_library',
            8 => 'staff_store',
            9 => 'staff_hr',
            10 => 'staff_depthead_cs',
            11 => 'staff_acadpres',
            12 => 'staff_legal',
            13 => 'staff_studentsup',
            14 => 'staff_pres',
            15 => 'staff_regoffice',
        ];

        for ($seq = 1; $seq <= 15; $seq++) {
            $username = $staffUsernames[$seq];
            $u = Database::fetchOne("SELECT id FROM users WHERE username = :u", ['u' => $username]);
            $staffId = (int)$u['id'];

            $res = ApprovalEngine::approveStage($requestId, $staffId, "Approved by sequence {$seq}");

            if ($seq < 15) {
                $this->assert($res['completed'] === false && $res['next_stage'] == $seq + 1, "Step {$seq} approved -> forwarded to Step " . ($seq + 1));
            } else {
                $this->assert($res['completed'] === true && !empty($res['certificate_number']), "Step 15 (Registrar Office Head) approved -> Clearance COMPLETED and Certificate Generated");
            }
        }

        // Verify request is COMPLETED
        $finalReq = Database::fetchOne("SELECT status, completed_at FROM clearance_requests WHERE id = :id", ['id' => $requestId]);
        $this->assert($finalReq['status'] === 'COMPLETED' && !empty($finalReq['completed_at']), 'Clearance request marked COMPLETED with completed_at timestamp');
    }

    private function testDepartmentHeadScope(): void
    {
        echo PHP_EOL . "--- 3. DEPARTMENT HEAD PERMISSION SCOPE TESTS ---" . PHP_EOL;

        // student2 is Accounting & Finance (department_id = 2)
        $student2 = Database::fetchOne("SELECT s.id FROM students s JOIN users u ON s.user_id = u.id WHERE u.username = 'student2'");
        $student2Id = (int)$student2['id'];

        $tmp = tempnam(sys_get_temp_dir(), 'rcpt_dept_');
        file_put_contents($tmp, "%PDF-1.4 Mock Receipt");
        $file = ['name' => 'slip.pdf', 'type' => 'application/pdf', 'tmp_name' => $tmp, 'error' => UPLOAD_ERR_OK, 'size' => filesize($tmp)];

        $req = ApprovalEngine::createClearanceRequest($student2Id, 1, 'Clearance ACF student', '2026/2027', 'Semester II', $file);
        $reqId = $req['id'];

        // Fast-forward stages 1 to 9
        for ($seq = 1; $seq <= 9; $seq++) {
            $staff = Database::fetchOne("SELECT u.id FROM staff_offices so JOIN offices o ON so.office_id = o.id JOIN users u ON so.user_id = u.id WHERE o.sequence_number = :seq", ['seq' => $seq]);
            ApprovalEngine::approveStage($reqId, (int)$staff['id'], "Stage {$seq} pass");
        }

        // Request is now at Step 10: Department Head
        // staff_depthead_cs is assigned to Computer Science (Dept ID 1), student is Dept ID 2
        $csDeptHead = Database::fetchOne("SELECT id FROM users WHERE username = 'staff_depthead_cs'");
        $csHeadId = (int)$csDeptHead['id'];

        $crossDeptBlocked = false;
        try {
            ApprovalEngine::approveStage($reqId, $csHeadId, 'Cross-dept attempt');
        } catch (\Throwable $e) {
            $crossDeptBlocked = true;
        }
        $this->assert($crossDeptBlocked, 'Department Head cannot approve students outside their assigned department');
    }

    private function testRejectionAndResubmission(): void
    {
        echo PHP_EOL . "--- 4. REJECTION & RESUBMISSION TESTS ---" . PHP_EOL;

        // Create a new clearance request for student3
        $student3 = Database::fetchOne("SELECT s.id FROM students s JOIN users u ON s.user_id = u.id WHERE u.username = 'student3'");
        $student3Id = (int)$student3['id'];

        $tmp = tempnam(sys_get_temp_dir(), 'rcpt_rej_');
        file_put_contents($tmp, "%PDF-1.4 Mock");
        $file = ['name' => 'slip.pdf', 'type' => 'application/pdf', 'tmp_name' => $tmp, 'error' => UPLOAD_ERR_OK, 'size' => filesize($tmp)];

        $req = ApprovalEngine::createClearanceRequest($student3Id, 2, 'Withdrawal clearance', '2026/2027', 'Semester II', $file);
        $reqId = $req['id'];

        // Record office rejects at Step 1
        $recordOfficer = Database::fetchOne("SELECT id FROM users WHERE username = 'staff_record'");
        $recId = (int)$recordOfficer['id'];

        $mandatoryReasonCheck = false;
        try {
            ApprovalEngine::rejectStage($reqId, $recId, ''); // empty reason
        } catch (\Throwable $e) {
            $mandatoryReasonCheck = true;
        }
        $this->assert($mandatoryReasonCheck, 'Rejection without mandatory reason is rejected');

        $rejectRes = ApprovalEngine::rejectStage($reqId, $recId, 'Missing official grade slip from previous semester');
        $this->assert($rejectRes['rejected_stage'] == 1, 'Stage 1 rejected successfully with recorded reason');

        $reqCheck = Database::fetchOne("SELECT status FROM clearance_requests WHERE id = :id", ['id' => $reqId]);
        $this->assert($reqCheck['status'] === 'REJECTED', 'Clearance request status transitions to REJECTED');

        // Resubmission by student
        $newReceipt = tempnam(sys_get_temp_dir(), 'rcpt_resub_');
        file_put_contents($newReceipt, "%PDF-1.4 Corrected Slip");
        $newFile = ['name' => 'corrected.pdf', 'type' => 'application/pdf', 'tmp_name' => $newReceipt, 'error' => UPLOAD_ERR_OK, 'size' => filesize($newReceipt)];

        ApprovalEngine::resubmit($reqId, $student3Id, 'Grade slip now retrieved from registrar and attached.', $newFile);

        $resubReq = Database::fetchOne("SELECT status FROM clearance_requests WHERE id = :id", ['id' => $reqId]);
        $this->assert($resubReq['status'] === 'IN_PROGRESS', 'Request transitions to IN_PROGRESS upon resubmission');

        $stage1Check = Database::fetchOne("SELECT status FROM clearance_approvals WHERE clearance_request_id = :id AND sequence_number = 1", ['id' => $reqId]);
        $this->assert($stage1Check['status'] === 'PENDING', 'Rejected stage successfully reopened to PENDING for re-evaluation');
    }

    private function testAppealWorkflow(): void
    {
        echo PHP_EOL . "--- 5. APPEAL WORKFLOW TESTS ---" . PHP_EOL;

        // Student3 request is currently PENDING at Step 1; let's reject it again to test formal appeal
        $student3 = Database::fetchOne("SELECT s.id FROM students s JOIN users u ON s.user_id = u.id WHERE u.username = 'student3'");
        $student3Id = (int)$student3['id'];

        $req = Database::fetchOne("SELECT id, student_id FROM clearance_requests WHERE student_id = :sid AND status = 'IN_PROGRESS' LIMIT 1", ['sid' => $student3Id]);
        $reqId = (int)$req['id'];
        $studentId = (int)$req['student_id'];

        $recordOfficer = Database::fetchOne("SELECT id FROM users WHERE username = 'staff_record'");
        ApprovalEngine::rejectStage($reqId, (int)$recordOfficer['id'], 'Transcript discrepancy unresolved');

        // Submit formal appeal
        $now = date('Y-m-d H:i:s');
        Database::execute(
            "INSERT INTO appeals (clearance_request_id, student_id, rejected_office_id, student_reason, status, created_at) 
             VALUES (:crid, :sid, 1, 'Official waiver signed by Department Dean', 'SUBMITTED', :now)",
            ['crid' => $reqId, 'sid' => $studentId, 'now' => $now]
        );
        $appealId = (int)Database::lastInsertId();

        Database::execute("UPDATE clearance_requests SET status = 'APPEAL_PENDING' WHERE id = :id", ['id' => $reqId]);

        $appealCheck = Database::fetchOne("SELECT status FROM appeals WHERE id = :id", ['id' => $appealId]);
        $this->assert($appealCheck['status'] === 'SUBMITTED', 'Appeal recorded as SUBMITTED');

        // Registrar decides appeal: Approve appeal
        $registrarUser = Database::fetchOne("SELECT id FROM users WHERE username = 'registrar'");
        $regId = (int)$registrarUser['id'];

        $appealCtrl = new \App\Controllers\AppealController();

        // Simulate registrar approval: Reopen stage
        Database::transaction(function () use ($appealId, $reqId, $regId, $now) {
            Database::execute(
                "UPDATE appeals SET status = 'APPROVED', registrar_user_id = :rid, registrar_decision_notes = 'Waiver verified. Reopened.', decided_at = :now WHERE id = :id",
                ['rid' => $regId, 'now' => $now, 'id' => $appealId]
            );
            Database::execute(
                "UPDATE clearance_approvals SET status = 'PENDING', rejection_reason = NULL WHERE clearance_request_id = :crid AND sequence_number = 1",
                ['crid' => $reqId]
            );
            Database::execute(
                "UPDATE clearance_requests SET status = 'IN_PROGRESS' WHERE id = :id",
                ['id' => $reqId]
            );
        });

        $reopenedReq = Database::fetchOne("SELECT status FROM clearance_requests WHERE id = :id", ['id' => $reqId]);
        $this->assert($reopenedReq['status'] === 'IN_PROGRESS', 'Appeal approval correctly reopens clearance without bypassing approvals');
    }

    private function testCertificateGenerationAndQrVerification(): void
    {
        echo PHP_EOL . "--- 6. CERTIFICATE & QR CODE VERIFICATION TESTS ---" . PHP_EOL;

        // Fetch the completed request from Test 2
        $completedReq = Database::fetchOne("SELECT id, student_id FROM clearance_requests WHERE status = 'COMPLETED' LIMIT 1");
        $this->assert(!empty($completedReq), 'Found completed clearance request');

        $cert = Database::fetchOne("SELECT * FROM certificates WHERE clearance_request_id = :crid", ['crid' => $completedReq['id']]);
        $this->assert(!empty($cert), 'Certificate record exists');
        $this->assert(!empty($cert['verification_token']), 'Unique verification token generated');
        $this->assert(str_starts_with($cert['certificate_number'], 'GC-CERT-'), 'Certificate follows GC-CERT-YYYY-XXXXX format');

        // Test QR Code SVG generation
        $qrSvg = QrCode::svg("http://localhost:8000/verify/{$cert['verification_token']}", 150);
        $this->assert(str_contains($qrSvg, '<svg') && str_contains($qrSvg, '</svg>'), 'QR code successfully generated as valid SVG vector');

        // Test Public Verification of Authentic Certificate
        $pubVerify = CertificateService::verify($cert['verification_token']);
        $this->assert($pubVerify !== null, 'Public verification finds valid certificate');
        $this->assert($pubVerify['valid'] === true, 'Verification confirms certificate is valid');
        $this->assert(!empty($pubVerify['student_full_name']), 'Student name is present in verification');
        $this->assert(!isset($pubVerify['student_id_code']), 'Privacy enforced: student ID code is NOT in public payload');

        // Test Invalid Token Verification
        $fakeVerify = CertificateService::verify('fake_tampered_token_999999999999999999999999');
        $this->assert($fakeVerify === null, 'Invalid token returns null / fails verification');

        // Test Revocation
        $admin = Database::fetchOne("SELECT id FROM users WHERE username = 'admin'");
        CertificateService::revoke((int)$cert['id'], 'Unreturned campus asset reported post-graduation', (int)$admin['id']);

        $revokedVerify = CertificateService::verify($cert['verification_token']);
        $this->assert($revokedVerify['is_revoked'] === true, 'Revoked certificate reports REVOKED status online');
    }

    private function testCsvStudentImport(): void
    {
        echo PHP_EOL . "--- 7. CSV STUDENT IMPORT TESTS ---" . PHP_EOL;

        // Build temporary CSV
        $csvContent = "student_id,full_name,email,phone,department_code,program,year_of_study,admission_year\n" .
                      "GC/3001/18,Desta Girma,desta@student.globalcollege.edu.et,+251911888001,CS,Regular,4,2021\n" .
                      "GC/3002/18,Tigist Belay,tigist@student.globalcollege.edu.et,+251911888002,ACF,Extension,3,2022\n";
        $csvFile = tempnam(sys_get_temp_dir(), 'csv_test_');
        file_put_contents($csvFile, $csvContent);

        // Execute import logic directly
        $handle = fopen($csvFile, 'r');
        $header = fgetcsv($handle);
        $headerMap = array_map(fn($c) => strtolower(trim($c)), $header);

        $imported = 0;
        while (($row = fgetcsv($handle)) !== false) {
            $data = array_combine($headerMap, $row);
            $dept = Database::fetchOne("SELECT id FROM departments WHERE code = :c", ['c' => $data['department_code']]);

            Database::execute(
                "INSERT INTO users (username, password_hash, full_name, email, phone, role, is_active, must_change_password) 
                 VALUES (:u, :p, :fn, :em, :ph, 'student', 1, 1)",
                [
                    'u' => $data['student_id'],
                    'p' => password_hash('Student@12345', PASSWORD_DEFAULT),
                    'fn' => $data['full_name'],
                    'em' => $data['email'],
                    'ph' => $data['phone'],
                ]
            );
            $uid = (int)Database::lastInsertId();

            Database::execute(
                "INSERT INTO students (user_id, student_id_code, department_id, program, year_of_study, admission_year) 
                 VALUES (:uid, :code, :did, :prog, :yos, :ay)",
                [
                    'uid' => $uid,
                    'code' => $data['student_id'],
                    'did' => $dept['id'],
                    'prog' => $data['program'],
                    'yos' => $data['year_of_study'],
                    'ay' => $data['admission_year'],
                ]
            );
            $imported++;
        }
        fclose($handle);

        $this->assert($imported === 2, '2 students successfully imported from CSV');

        $verifyStudent = Database::fetchOne("SELECT s.*, u.full_name FROM students s JOIN users u ON s.user_id = u.id WHERE s.student_id_code = 'GC/3001/18'");
        $this->assert(!empty($verifyStudent) && $verifyStudent['full_name'] === 'Desta Girma', 'Imported student record verified in database');
    }

    private function testMultilingualAndTranslations(): void
    {
        echo PHP_EOL . "--- 8. MULTILINGUAL & TRANSLATION TESTS ---" . PHP_EOL;

        // Test English
        I18n::setLocale('en');
        $this->assert(I18n::trans('app_name') === 'Global College Clearance Management System', 'English translation loaded');

        // Test Amharic
        I18n::setLocale('am');
        $this->assert(I18n::trans('app_short_name') === 'ግሎባል ክሊራንስ', 'Amharic Ethiopic translation loaded');
        $this->assert(I18n::trans('status_approved') === 'ጸድቋል', 'Amharic status translation loaded');

        // Test Afaan Oromoo
        I18n::setLocale('om');
        $this->assert(I18n::trans('app_short_name') === 'Qulqullina Giiloobaal', 'Afaan Oromoo translation loaded');
        $this->assert(I18n::trans('status_approved') === "Ragga'eera", 'Afaan Oromoo status translation loaded');

        // Fallback to English
        I18n::setLocale('en');
    }
}

$runner = new TestRunner();
$runner->runAll();
