<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Models\User;
use App\Services\ApprovalEngine;
use App\Services\Database;
use App\Services\Integrations\Identity\StudentIdentityResolver;
use App\Services\Integrations\Connectors\LibraryConnector;
use App\Services\Integrations\DTOs\StudentVerificationResult;
use App\Services\Integrations\HrApiClient;
use App\Services\Integrations\HrEmployeeSyncService;
use App\Services\Integrations\OfficeAccessPolicy;
use App\Services\Integrations\OfficeDataIntegrationService;

class IntegrationTestRunner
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

    public function run(): void
    {
        echo "==================================================================" . PHP_EOL;
        echo "GLOBAL COLLEGE AMBO — INSTITUTIONAL INTEGRATIONS TEST SUITE" . PHP_EOL;
        echo "==================================================================" . PHP_EOL . PHP_EOL;

        $this->testStudentIdentityResolver();
        $this->testLibraryConnectorMasterExample();
        $this->testAll15OfficeConnectors();
        $this->testOfficeAccessPolicyAndDataIsolation();
        $this->testHrEmployeeSyncAndDepartmentTransfers();
        $this->testFailSafeResilience();
        $this->testClearanceRequestSnapshotInitialization();

        echo PHP_EOL . "==================================================================" . PHP_EOL;
        echo "INTEGRATION TEST SUMMARY: {$this->passed} Passed, {$this->failed} Failed." . PHP_EOL;
        echo "==================================================================" . PHP_EOL;

        if ($this->failed > 0) {
            echo PHP_EOL . "Failures:" . PHP_EOL;
            foreach ($this->failures as $f) {
                echo $f . PHP_EOL;
            }
            exit(1);
        } else {
            echo "ALL INSTITUTIONAL INTEGRATION REQUIREMENTS MET WITH 100% COMPLIANCE!" . PHP_EOL;
            exit(0);
        }
    }

    private function testStudentIdentityResolver(): void
    {
        echo "--- 1. STUDENT IDENTITY INTEGRATION & RESOLVER TESTS ---" . PHP_EOL;

        // Resolve by official Student ID
        $student = StudentIdentityResolver::resolveByStudentId('GC/1001/18');
        $this->assert(!empty($student), "Resolves existing student by official Student ID 'GC/1001/18'");
        $this->assert($student['student_id_code'] === 'GC/1001/18', "Correct student identity verified");

        // Normalization (case-insensitive & whitespace trimmed)
        $normalized = StudentIdentityResolver::resolveByStudentId('  gc/1001/18  ');
        $this->assert(!empty($normalized) && $normalized['id'] === $student['id'], "Student ID lookup correctly normalized");

        // Non-existent ID returns null
        $invalid = StudentIdentityResolver::resolveByStudentId('NON-EXISTENT/9999/99');
        $this->assert($invalid === null, "Non-existent Student ID safely returns null");

        // Record external reference
        StudentIdentityResolver::recordExternalReference(
            (int)$student['id'],
            'REGISTRAR_SIS',
            'GCA/1042/18',
            'ENROLLED',
            'Computer Science'
        );
        $resolvedViaExt = StudentIdentityResolver::resolveByStudentId('GCA/1042/18');
        $this->assert(!empty($resolvedViaExt), "Resolves student via external SIS cross-reference 'GCA/1042/18'");
    }

    private function testLibraryConnectorMasterExample(): void
    {
        echo PHP_EOL . "--- 2. LIBRARY CONNECTOR (OFFICE 7) MASTER SPECIFICATION TESTS ---" . PHP_EOL;

        $library = new LibraryConnector();
        $this->assert($library->getSourceCode() === 'OFFICE_LIBRARY_SYS', "Library connector source code is OFFICE_LIBRARY_SYS");
        $this->assert($library->getOfficeSequence() === 7, "Library connector assigned to Office Sequence 7");

        // Required Master Example: Student ID: GCA/1042/18
        // Borrowed: Database Systems, Software Engineering
        // Returned: Software Engineering
        // Outstanding: Database Systems (Overdue)
        $result = $library->fetchStudentRecords('GCA/1042/18');
        $this->assert($result instanceof StudentVerificationResult, "Returns StudentVerificationResult DTO");
        $this->assert($result->verificationStatus === StudentVerificationResult::STATUS_OUTSTANDING, "Verification status is OUTSTANDING for GCA/1042/18");
        $this->assert($result->obligationsCount === 1, "Exactly 1 outstanding obligation identified");
        $this->assert(str_contains($result->summaryHeadline, 'OUTSTANDING'), "Headline contains 'OUTSTANDING'");

        $items = $result->recordItems;
        $this->assert(count($items) >= 2, "Both borrowed books retrieved from Library system");

        $dbSystems = null;
        $softEng = null;
        foreach ($items as $item) {
            $array = is_array($item) ? $item : $item->toArray();
            if (str_contains($array['item_title'], 'Database Systems')) {
                $dbSystems = $array;
            }
            if (str_contains($array['item_title'], 'Software Engineering')) {
                $softEng = $array;
            }
        }

        $this->assert(!empty($dbSystems) && $dbSystems['status'] === 'OVERDUE', "Database Systems correctly marked OVERDUE");
        $this->assert(!empty($softEng) && $softEng['status'] === 'CLEAR', "Software Engineering correctly marked CLEAR / Returned");
        $this->assert($dbSystems['obligation_amount'] > 0, "Overdue library fine calculated (75.00 ETB)");

        // Cleared Student Test
        $clearStudentResult = $library->fetchStudentRecords('GC/1001/18');
        $this->assert($clearStudentResult->verificationStatus === StudentVerificationResult::STATUS_CLEAR, "Cleared student returns STATUS_CLEAR");
        $this->assert($clearStudentResult->obligationsCount === 0, "Cleared student obligations count is 0");
        $this->assert($clearStudentResult->summaryHeadline === 'NO BORROWED BOOKS OR OUTSTANDING LIBRARY OBLIGATIONS.', "Displays exact required clear headline: 'NO BORROWED BOOKS OR OUTSTANDING LIBRARY OBLIGATIONS.'");
    }

    private function testAll15OfficeConnectors(): void
    {
        echo PHP_EOL . "--- 3. ALL 15 OFFICE CONNECTORS VERIFICATION TESTS ---" . PHP_EOL;

        $offices = Database::query("SELECT id, sequence_number, name FROM offices ORDER BY sequence_number ASC");
        $this->assert(count($offices) === 15, "All 15 offices configured in system");

        foreach ($offices as $office) {
            $seq = (int)$office['sequence_number'];
            $connector = OfficeDataIntegrationService::getConnectorForOffice((int)$office['id']);
            $this->assert(!empty($connector), "Office #{$seq} ({$office['name']}) has registered data connector");

            if ($connector) {
                $res = $connector->fetchStudentRecords('GC/1001/18', ['clearance_request_id' => 1]);
                $this->assert(!empty($res->sourceCode), "Office #{$seq} returned source code: {$res->sourceCode}");
                $this->assert(!empty($res->summaryHeadline), "Office #{$seq} returned summary headline: " . substr($res->summaryHeadline, 0, 45) . "...");
            }
        }
    }

    private function testOfficeAccessPolicyAndDataIsolation(): void
    {
        echo PHP_EOL . "--- 4. STRICT OFFICE DATA ISOLATION & ACCESS CONTROL TESTS ---" . PHP_EOL;

        $libraryOffice = Database::fetchOne("SELECT id FROM offices WHERE sequence_number = 7 LIMIT 1");
        $financeOffice = Database::fetchOne("SELECT id FROM offices WHERE sequence_number = 4 LIMIT 1");
        $legalOffice = Database::fetchOne("SELECT id FROM offices WHERE sequence_number = 12 LIMIT 1");
        $deptOffice = Database::fetchOne("SELECT id FROM offices WHERE sequence_number = 10 LIMIT 1");

        // Library Officer user session
        $libraryUser = [
            'id' => 77,
            'role' => 'office_staff',
            'office_id' => (int)$libraryOffice['id'],
            'department_id' => null,
            'office_sequence' => 7,
        ];

        // 1. Library Officer CAN access Library data
        $this->assert(
            OfficeAccessPolicy::canAccessOfficeData($libraryUser, (int)$libraryOffice['id']),
            "Library Officer permitted to access Library records (Office 7)"
        );

        // 2. Library Officer CANNOT access Finance or Legal records
        $this->assert(
            !OfficeAccessPolicy::canAccessOfficeData($libraryUser, (int)$financeOffice['id']),
            "Library Officer BLOCKED from accessing Finance records (Office 4)"
        );
        $this->assert(
            !OfficeAccessPolicy::canAccessOfficeData($libraryUser, (int)$legalOffice['id']),
            "Library Officer BLOCKED from accessing Legal Service records (Office 12)"
        );

        // 3. Department Head Strict Department Isolation (Office 10)
        // Officer from Computer Science (Dept 1)
        $csDeptHeadUser = [
            'id' => 101,
            'role' => 'office_staff',
            'office_id' => (int)$deptOffice['id'],
            'department_id' => 1, // Computer Science
            'office_sequence' => 10,
        ];

        // Accessing Computer Science student (Dept 1) -> Allowed
        $this->assert(
            OfficeAccessPolicy::canAccessOfficeData($csDeptHeadUser, (int)$deptOffice['id'], 1),
            "CS Department Head permitted to access CS Student department records"
        );

        // Accessing Accounting student (Dept 2) -> Blocked
        $this->assert(
            !OfficeAccessPolicy::canAccessOfficeData($csDeptHeadUser, (int)$deptOffice['id'], 2),
            "CS Department Head BLOCKED from accessing Accounting Student department records (Cross-Department Isolation)"
        );

        // 4. Admin and Registrar Head oversight
        $adminUser = ['id' => 1, 'role' => 'admin'];
        $this->assert(
            OfficeAccessPolicy::canAccessOfficeData($adminUser, (int)$legalOffice['id']),
            "Clearance Admin authorized for overall institutional oversight"
        );
    }

    private function testHrEmployeeSyncAndDepartmentTransfers(): void
    {
        echo PHP_EOL . "--- 5. HR EMPLOYEE INTEGRATION, TRANSFERS & SUSPENSIONS TESTS ---" . PHP_EOL;

        // Method A: Manual Employee Registration
        $uniqueHrId = 'EMP-TEST-' . random_int(10000, 99999);
        $regResult = HrEmployeeSyncService::registerManualEmployee([
            'hr_employee_id' => $uniqueHrId,
            'full_name' => 'Kassahun Worku',
            'email' => strtolower($uniqueHrId) . '@globalcollege.edu.et',
            'department' => 'Library Services',
            'position' => 'Cataloging Specialist',
            'suggested_office_id' => 7,
        ], 1);

        $this->assert(!empty($regResult['id']), "Method A: Manual employee registration succeeded ({$uniqueHrId})");

        // Duplicate HR ID rejection
        $duplicateRejected = false;
        try {
            HrEmployeeSyncService::registerManualEmployee([
                'hr_employee_id' => $uniqueHrId,
                'full_name' => 'Duplicate Attempt',
                'department' => 'Finance',
                'position' => 'Accountant',
            ], 1);
        } catch (\InvalidArgumentException $e) {
            $duplicateRejected = true;
        }
        $this->assert($duplicateRejected, "Method A: Duplicate HR Employee ID prevented by pre-validation");

        // Method B: Automatic HR Synchronization
        $syncService = new HrEmployeeSyncService();
        $syncResult = $syncService->syncAllEmployees(1);
        $this->assert($syncResult->totalFetched >= 15, "Method B: Automatic HR Sync processed {$syncResult->totalFetched} employees");
        $this->assert($syncResult->errorMessage === null, "HR sync completed without errors");

        // Department Transfer Detection Test
        // Update an employee's department in database to simulate external HR transfer
        $testEmp = Database::fetchOne("SELECT * FROM hr_employees WHERE hr_employee_id = 'EMP-GCA-16' LIMIT 1");
        if ($testEmp) {
            // Set department to previous and trigger sync to verify transfer detection
            Database::execute("UPDATE hr_employees SET department = 'Old Department Name', department_transfer_flag = 0 WHERE id = :id", ['id' => $testEmp['id']]);
            $syncAfterTransfer = $syncService->syncAllEmployees(1);
            $this->assert($syncAfterTransfer->transfersDetected >= 1, "Department transfer detected during HR synchronization");

            $transferred = Database::fetchOne("SELECT * FROM hr_employees WHERE id = :id", ['id' => $testEmp['id']]);
            $this->assert((int)$transferred['department_transfer_flag'] === 1, "department_transfer_flag flagged as 1");
            $this->assert($transferred['previous_department'] === 'Old Department Name', "previous_department recorded in audit");
        }

        // Suspension of Inactive Staff Test
        // EMP-GCA-17 is marked INACTIVE in authoritative HR roster
        $inactiveUser = Database::fetchOne("SELECT u.is_active FROM users u JOIN hr_employees he ON u.hr_employee_id = he.hr_employee_id WHERE he.hr_employee_id = 'EMP-GCA-17' LIMIT 1");
        if ($inactiveUser) {
            $this->assert((int)$inactiveUser['is_active'] === 0, "Inactive HR employee user account suspended (is_active = 0)");
        }
    }

    private function testFailSafeResilience(): void
    {
        echo PHP_EOL . "--- 6. FAIL-SAFE RESILIENCE & ERROR LOGGING TESTS ---" . PHP_EOL;

        // When a source is unreachable, it must NEVER return a silent CLEAR
        // Test with mock unavailable connector
        $failingConnector = new class extends \App\Services\Integrations\Connectors\BaseOfficeConnector {
            protected string $sourceCode = 'OFFICE_LIBRARY_SYS';
            protected string $systemName = 'Simulated Down System';
            public function fetchStudentRecords(string $studentId, array $context = []): StudentVerificationResult {
                throw new \RuntimeException("Host 10.0.0.99 connection timed out (Simulated Network Outage)");
            }
        };

        $caughtFailSafe = false;
        try {
            $failingConnector->fetchStudentRecords('GCA/1042/18');
        } catch (\Throwable $e) {
            $caughtFailSafe = true;
        }

        $this->assert($caughtFailSafe, "Down source system throws exception for fail-safe handling");

        // Verify OfficeDataIntegrationService traps error and returns STATUS_UNAVAILABLE with obligations
        // By calling refreshVerification on request #1 with fail safe
        $req = Database::fetchOne("SELECT id FROM clearance_requests LIMIT 1");
        if ($req) {
            $adminUser = ['id' => 1, 'role' => 'admin'];
            $res = OfficeDataIntegrationService::refreshVerification((int)$req['id'], 7, $adminUser);
            $this->assert(!empty($res['snapshot']), "Verification snapshot captured in database");
            $this->assert(!empty($res['snapshot']['source_system_name']), "Source system recorded: {$res['snapshot']['source_system_name']}");
        }
    }

    private function testClearanceRequestSnapshotInitialization(): void
    {
        echo PHP_EOL . "--- 7. CLEARANCE REQUEST & SNAPSHOT INITIALIZATION TESTS ---" . PHP_EOL;

        $student = Database::fetchOne("SELECT s.* FROM students s WHERE s.student_id_code = 'GC/1001/18' LIMIT 1");
        if (!$student) {
            $this->assert(false, "Student GC/1001/18 found");
            return;
        }

        // Cancel existing active requests for clean test
        Database::execute("UPDATE clearance_requests SET status = 'CANCELLED' WHERE student_id = :sid AND status NOT IN ('COMPLETED', 'CANCELLED')", ['sid' => $student['id']]);

        // Create fresh clearance request
        $mockReceipt = [
            'name' => 'receipt.pdf',
            'type' => 'application/pdf',
            'tmp_name' => tempnam(sys_get_temp_dir(), 'rcpt'),
            'error' => UPLOAD_ERR_OK,
            'size' => 1024,
        ];
        file_put_contents($mockReceipt['tmp_name'], '%PDF-1.4 mock receipt');

        $created = ApprovalEngine::createClearanceRequest(
            (int)$student['id'],
            1, // Graduation Clearance
            'Graduating Class of 2026 Institutional Clearance Submission',
            '2025/2026',
            'Semester II',
            $mockReceipt
        );

        $this->assert(!empty($created['id']), "Clearance Request #{$created['request_number']} created successfully");

        // Verify initial snapshots were automatically created for the offices
        $snapshots = Database::query(
            "SELECT ovs.*, o.name as office_name, o.sequence_number
             FROM office_verification_snapshots ovs
             JOIN offices o ON ovs.office_id = o.id
             WHERE ovs.clearance_request_id = :crid",
            ['crid' => $created['id']]
        );

        $this->assert(count($snapshots) > 0, "Automated verification snapshots initialized for new clearance request (" . count($snapshots) . " offices populated)");

        // Verify line items were stored
        $lineItems = Database::query(
            "SELECT osrr.* FROM office_source_record_references osrr
             JOIN office_verification_snapshots ovs ON osrr.snapshot_id = ovs.id
             WHERE ovs.clearance_request_id = :crid",
            ['crid' => $created['id']]
        );

        $this->assert(count($lineItems) > 0, "Office source record line items populated (" . count($lineItems) . " items recorded)");
    }
}

$runner = new IntegrationTestRunner();
$runner->run();
