<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Services\Database;

echo "=== Global College Clearance Database Migration Runner ===" . PHP_EOL;

$options = getopt('', ['fresh', 'seed', 'sqlite']);

if (isset($options['sqlite'])) {
    putenv('DB_CONNECTION=sqlite');
    $_ENV['DB_CONNECTION'] = 'sqlite';
    $_SERVER['DB_CONNECTION'] = 'sqlite';
}

$driver = Database::getDriver();
echo "Active Database Driver: " . strtoupper($driver) . PHP_EOL;

if ($driver === 'sqlite') {
    echo "Using SQLite database file..." . PHP_EOL;
    initSqliteDatabase();
} else {
    echo "Using MySQL database..." . PHP_EOL;
    initMysqlDatabase();
}

if (isset($options['seed']) || isset($options['fresh'])) {
    echo "Seeding initial data..." . PHP_EOL;
    seedDatabase();
}

// Run institutional integration schema migration
require __DIR__ . '/migrate_integrations.php';

echo "Database migration completed successfully!" . PHP_EOL;

function initMysqlDatabase(): void
{
    $schemaFile = dirname(__DIR__) . '/database/schema.sql';
    if (!file_exists($schemaFile)) {
        throw new RuntimeException("Schema file not found at {$schemaFile}");
    }

    $sql = file_get_contents($schemaFile);
    $pdo = Database::getConnection();

    // Execute multi-statement SQL
    $pdo->exec($sql);
    echo "MySQL tables migrated successfully." . PHP_EOL;
}

function initSqliteDatabase(): void
{
    $pdo = Database::getConnection();

    // SQLite compatible schema definition matching all entities
    $pdo->exec("PRAGMA foreign_keys = OFF;");

    $tables = [
        "DROP TABLE IF EXISTS system_settings;",
        "DROP TABLE IF EXISTS activity_logs;",
        "DROP TABLE IF EXISTS notifications;",
        "DROP TABLE IF EXISTS password_reset_requests;",
        "DROP TABLE IF EXISTS certificates;",
        "DROP TABLE IF EXISTS appeals;",
        "DROP TABLE IF EXISTS clearance_resubmissions;",
        "DROP TABLE IF EXISTS approval_history;",
        "DROP TABLE IF EXISTS clearance_approvals;",
        "DROP TABLE IF EXISTS payment_receipts;",
        "DROP TABLE IF EXISTS clearance_requests;",
        "DROP TABLE IF EXISTS students;",
        "DROP TABLE IF EXISTS staff_offices;",
        "DROP TABLE IF EXISTS clearance_types;",
        "DROP TABLE IF EXISTS offices;",
        "DROP TABLE IF EXISTS departments;",
        "DROP TABLE IF EXISTS users;",
        "DROP TABLE IF EXISTS roles;",

        "CREATE TABLE roles (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            slug TEXT NOT NULL UNIQUE,
            name TEXT NOT NULL,
            description TEXT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );",

        "CREATE TABLE users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            full_name TEXT NOT NULL,
            email TEXT NULL UNIQUE,
            phone TEXT NULL,
            role TEXT NOT NULL DEFAULT 'student',
            is_active INTEGER NOT NULL DEFAULT 1,
            failed_logins INTEGER NOT NULL DEFAULT 0,
            locked_until DATETIME NULL,
            must_change_password INTEGER NOT NULL DEFAULT 0,
            preferred_language TEXT NOT NULL DEFAULT 'en',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );",

        "CREATE TABLE departments (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            code TEXT NOT NULL UNIQUE,
            name TEXT NOT NULL,
            description TEXT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );",

        "CREATE TABLE offices (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            sequence_number INTEGER NOT NULL UNIQUE,
            code TEXT NOT NULL UNIQUE,
            name TEXT NOT NULL,
            description TEXT NULL,
            is_active INTEGER NOT NULL DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );",

        "CREATE TABLE staff_offices (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            office_id INTEGER NOT NULL,
            department_id INTEGER NULL,
            assigned_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (office_id) REFERENCES offices(id) ON DELETE CASCADE,
            FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL,
            UNIQUE (user_id, office_id, department_id)
        );",

        "CREATE TABLE students (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL UNIQUE,
            student_id_code TEXT NOT NULL UNIQUE,
            department_id INTEGER NOT NULL,
            program TEXT NOT NULL DEFAULT 'Regular',
            year_of_study INTEGER NOT NULL DEFAULT 1,
            admission_year INTEGER NOT NULL DEFAULT 2024,
            phone TEXT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE RESTRICT
        );",

        "CREATE TABLE clearance_types (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            code TEXT NOT NULL UNIQUE,
            name TEXT NOT NULL,
            description TEXT NULL,
            is_active INTEGER NOT NULL DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );",

        "CREATE TABLE clearance_requests (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            request_number TEXT NOT NULL UNIQUE,
            student_id INTEGER NOT NULL,
            clearance_type_id INTEGER NOT NULL,
            academic_year TEXT NOT NULL,
            semester TEXT NOT NULL,
            reason TEXT NOT NULL,
            current_office_sequence INTEGER NOT NULL DEFAULT 1,
            status TEXT NOT NULL DEFAULT 'SUBMITTED',
            declaration_accepted INTEGER NOT NULL DEFAULT 1,
            submitted_at DATETIME NOT NULL,
            completed_at DATETIME NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE RESTRICT,
            FOREIGN KEY (clearance_type_id) REFERENCES clearance_types(id) ON DELETE RESTRICT
        );",

        "CREATE TABLE payment_receipts (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            clearance_request_id INTEGER NOT NULL,
            original_filename TEXT NOT NULL,
            stored_filename TEXT NOT NULL,
            file_path TEXT NOT NULL,
            file_size INTEGER NOT NULL,
            mime_type TEXT NOT NULL,
            uploaded_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (clearance_request_id) REFERENCES clearance_requests(id) ON DELETE CASCADE
        );",

        "CREATE TABLE clearance_approvals (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            clearance_request_id INTEGER NOT NULL,
            office_id INTEGER NOT NULL,
            sequence_number INTEGER NOT NULL,
            status TEXT NOT NULL DEFAULT 'LOCKED',
            acted_by_user_id INTEGER NULL,
            comments TEXT NULL,
            rejection_reason TEXT NULL,
            decision_at DATETIME NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (clearance_request_id) REFERENCES clearance_requests(id) ON DELETE CASCADE,
            FOREIGN KEY (office_id) REFERENCES offices(id) ON DELETE RESTRICT,
            FOREIGN KEY (acted_by_user_id) REFERENCES users(id) ON DELETE SET NULL,
            UNIQUE (clearance_request_id, office_id)
        );",

        "CREATE TABLE approval_history (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            clearance_request_id INTEGER NOT NULL,
            office_id INTEGER NULL,
            sequence_number INTEGER NULL,
            action TEXT NOT NULL,
            acted_by_user_id INTEGER NULL,
            notes TEXT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (clearance_request_id) REFERENCES clearance_requests(id) ON DELETE CASCADE,
            FOREIGN KEY (office_id) REFERENCES offices(id) ON DELETE SET NULL,
            FOREIGN KEY (acted_by_user_id) REFERENCES users(id) ON DELETE SET NULL
        );",

        "CREATE TABLE clearance_resubmissions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            clearance_request_id INTEGER NOT NULL,
            student_id INTEGER NOT NULL,
            explanation TEXT NOT NULL,
            new_receipt_id INTEGER NULL,
            submitted_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (clearance_request_id) REFERENCES clearance_requests(id) ON DELETE CASCADE,
            FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
            FOREIGN KEY (new_receipt_id) REFERENCES payment_receipts(id) ON DELETE SET NULL
        );",

        "CREATE TABLE appeals (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            clearance_request_id INTEGER NOT NULL,
            student_id INTEGER NOT NULL,
            rejected_office_id INTEGER NOT NULL,
            student_reason TEXT NOT NULL,
            supporting_attachment TEXT NULL,
            status TEXT NOT NULL DEFAULT 'SUBMITTED',
            registrar_user_id INTEGER NULL,
            registrar_decision_notes TEXT NULL,
            decided_at DATETIME NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (clearance_request_id) REFERENCES clearance_requests(id) ON DELETE CASCADE,
            FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
            FOREIGN KEY (rejected_office_id) REFERENCES offices(id) ON DELETE RESTRICT,
            FOREIGN KEY (registrar_user_id) REFERENCES users(id) ON DELETE SET NULL
        );",

        "CREATE TABLE certificates (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            certificate_number TEXT NOT NULL UNIQUE,
            clearance_request_id INTEGER NOT NULL UNIQUE,
            student_id INTEGER NOT NULL,
            verification_token TEXT NOT NULL UNIQUE,
            is_revoked INTEGER NOT NULL DEFAULT 0,
            revocation_reason TEXT NULL,
            revoked_by_user_id INTEGER NULL,
            issued_at DATETIME NOT NULL,
            revoked_at DATETIME NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (clearance_request_id) REFERENCES clearance_requests(id) ON DELETE CASCADE,
            FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE RESTRICT,
            FOREIGN KEY (revoked_by_user_id) REFERENCES users(id) ON DELETE SET NULL
        );",

        "CREATE TABLE password_reset_requests (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            reason TEXT NOT NULL,
            status TEXT NOT NULL DEFAULT 'PENDING',
            temp_password TEXT NULL,
            admin_notes TEXT NULL,
            processed_by_user_id INTEGER NULL,
            processed_at DATETIME NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (processed_by_user_id) REFERENCES users(id) ON DELETE SET NULL
        );",

        "CREATE TABLE notifications (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            title TEXT NOT NULL,
            message TEXT NOT NULL,
            link TEXT NULL,
            is_read INTEGER NOT NULL DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        );",

        "CREATE TABLE activity_logs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NULL,
            action TEXT NOT NULL,
            entity_type TEXT NULL,
            entity_id INTEGER NULL,
            ip_address TEXT NULL,
            user_agent TEXT NULL,
            details TEXT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        );",

        "CREATE TABLE system_settings (
            setting_key TEXT PRIMARY KEY,
            setting_value TEXT NOT NULL,
            description TEXT NULL,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );"
    ];

    foreach ($tables as $query) {
        $pdo->exec($query);
    }

    $pdo->exec("PRAGMA foreign_keys = ON;");
    echo "SQLite tables migrated successfully." . PHP_EOL;
}

function seedDatabase(): void
{
    $pdo = Database::getConnection();
    $seedFile = dirname(__DIR__) . '/database/sample_data.sql';
    if (!file_exists($seedFile)) {
        throw new RuntimeException("Seed file not found at {$seedFile}");
    }

    $sql = file_get_contents($seedFile);

    // Split and execute statements
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    foreach ($statements as $statement) {
        if (!empty($statement)) {
            $pdo->exec($statement);
        }
    }

    echo "Seed data inserted successfully." . PHP_EOL;
}
