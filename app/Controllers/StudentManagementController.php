<?php

namespace App\Controllers;

use App\Helpers\Request;
use App\Helpers\Response;
use App\Helpers\Session;
use App\Services\AuditService;
use App\Services\Database;

class StudentManagementController
{
    public function index(Request $request): void
    {
        $search = trim((string)$request->input('search', ''));
        $deptFilter = (int)$request->input('department_id', 0);

        $sql = "SELECT s.*, u.username, u.full_name, u.email, u.is_active, d.name as department_name, d.code as department_code 
                FROM students s 
                JOIN users u ON s.user_id = u.id 
                JOIN departments d ON s.department_id = d.id 
                WHERE 1=1";
        $params = [];

        if (!empty($search)) {
            $sql .= " AND (s.student_id_code LIKE :s1 OR u.full_name LIKE :s2 OR u.email LIKE :s3)";
            $params['s1'] = "%{$search}%";
            $params['s2'] = "%{$search}%";
            $params['s3'] = "%{$search}%";
        }

        if ($deptFilter > 0) {
            $sql .= " AND s.department_id = :dept";
            $params['dept'] = $deptFilter;
        }

        $sql .= " ORDER BY s.id DESC LIMIT 100";
        $students = Database::query($sql, $params);
        $departments = Database::query("SELECT * FROM departments ORDER BY name ASC");

        Response::view('registrar.students', [
            'layout' => 'app',
            'pageTitle' => 'Student Directory',
            'students' => $students,
            'departments' => $departments,
            'search' => $search,
            'deptFilter' => $deptFilter,
        ]);
    }

    public function showImport(Request $request): void
    {
        Response::view('registrar.import_students', [
            'layout' => 'app',
            'pageTitle' => 'Import Students via CSV',
        ]);
    }

    public function processImport(Request $request): void
    {
        $file = $request->file('csv_file');

        if (!$file || empty($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
            Response::redirect('/registrar/students/import', 'error', 'Please upload a valid CSV file.');
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($ext !== 'csv') {
            Response::redirect('/registrar/students/import', 'error', 'Invalid file type. Only .csv files are supported.');
        }

        $handle = fopen($file['tmp_name'], 'r');
        if (!$handle) {
            Response::redirect('/registrar/students/import', 'error', 'Failed to read uploaded CSV file.');
        }

        // Read header
        $header = fgetcsv($handle);
        if (!$header) {
            fclose($handle);
            Response::redirect('/registrar/students/import', 'error', 'CSV file appears to be empty.');
        }

        // Clean headers: lowercase and trim
        $headerMap = array_map(fn($col) => strtolower(trim($col)), $header);
        $requiredCols = ['student_id', 'full_name', 'department_code'];

        foreach ($requiredCols as $reqCol) {
            if (!in_array($reqCol, $headerMap, true)) {
                fclose($handle);
                Response::redirect('/registrar/students/import', 'error', "Missing required column in CSV header: {$reqCol}");
            }
        }

        // Cache departments for fast lookup
        $deptRows = Database::query("SELECT id, code FROM departments");
        $deptLookup = [];
        foreach ($deptRows as $d) {
            $deptLookup[strtoupper($d['code'])] = (int)$d['id'];
        }

        $imported = 0;
        $errors = [];
        $lineNum = 1;

        while (($row = fgetcsv($handle)) !== false) {
            $lineNum++;
            if (empty(array_filter($row))) {
                continue; // Skip blank lines
            }

            $data = [];
            foreach ($headerMap as $index => $colName) {
                $data[$colName] = isset($row[$index]) ? trim($row[$index]) : '';
            }

            $studentIdCode = $data['student_id'] ?? '';
            $fullName = $data['full_name'] ?? '';
            $deptCode = strtoupper($data['department_code'] ?? '');
            $email = $data['email'] ?? ($studentIdCode ? strtolower(str_replace('/', '.', $studentIdCode)) . '@student.globalcollege.edu.et' : '');
            $phone = $data['phone'] ?? '+251900000000';
            $program = in_array($data['program'] ?? '', ['Regular', 'Extension', 'Weekend'], true) ? $data['program'] : 'Regular';
            $yearOfStudy = (int)($data['year_of_study'] ?? 1) ?: 1;
            $admissionYear = (int)($data['admission_year'] ?? 2024) ?: 2024;

            if (empty($studentIdCode) || empty($fullName)) {
                $errors[] = "Line {$lineNum}: Student ID and Full Name cannot be empty.";
                continue;
            }

            if (!isset($deptLookup[$deptCode])) {
                $errors[] = "Line {$lineNum}: Department code '{$deptCode}' does not exist.";
                continue;
            }

            // Check if student ID already registered
            $exists = Database::fetchOne("SELECT id FROM students WHERE student_id_code = :code LIMIT 1", ['code' => $studentIdCode]);
            if ($exists) {
                $errors[] = "Line {$lineNum}: Student ID '{$studentIdCode}' already exists.";
                continue;
            }

            $deptId = $deptLookup[$deptCode];

            try {
                Database::transaction(function () use ($studentIdCode, $fullName, $email, $phone, $deptId, $program, $yearOfStudy, $admissionYear) {
                    $defaultPassword = 'Student@12345';
                    $hash = password_hash($defaultPassword, PASSWORD_DEFAULT);

                    // Insert User record
                    Database::execute(
                        "INSERT INTO users (username, password_hash, full_name, email, phone, role, is_active, must_change_password, created_at) 
                         VALUES (:u, :p, :fn, :em, :ph, 'student', 1, 1, :cat)",
                        [
                            'u' => $studentIdCode,
                            'p' => $hash,
                            'fn' => $fullName,
                            'em' => $email,
                            'ph' => $phone,
                            'cat' => date('Y-m-d H:i:s'),
                        ]
                    );

                    $userId = (int)Database::lastInsertId();

                    // Insert Student record
                    Database::execute(
                        "INSERT INTO students (user_id, student_id_code, department_id, program, year_of_study, admission_year, phone, created_at) 
                         VALUES (:uid, :code, :did, :prog, :yos, :ay, :ph, :cat)",
                        [
                            'uid' => $userId,
                            'code' => $studentIdCode,
                            'did' => $deptId,
                            'prog' => $program,
                            'yos' => $yearOfStudy,
                            'ay' => $admissionYear,
                            'ph' => $phone,
                            'cat' => date('Y-m-d H:i:s'),
                        ]
                    );
                });

                $imported++;
            } catch (\Throwable $e) {
                $errors[] = "Line {$lineNum}: Database error ({$e->getMessage()})";
            }
        }

        fclose($handle);

        AuditService::log('STUDENTS_IMPORTED_CSV', 'student', null, "Imported {$imported} student accounts. Errors: " . count($errors));

        Session::flash('import_summary', [
            'imported' => $imported,
            'errors' => $errors,
        ]);

        Response::redirect('/registrar/students/import', 'success', "Batch import completed: {$imported} students successfully registered.");
    }
}
