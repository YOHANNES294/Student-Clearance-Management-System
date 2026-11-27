# Global College Ambo — Database Architecture & Integration Schema Design

## 1. Overview
The database layer supports dual drivers: **MySQL 8+ (InnoDB)** in production environments and **SQLite 3** for local development and automated CI/CD testing.

The integration schema adds 10 specialized tables designed for enterprise reliability, high-speed querying, snapshot verification, and immutable audit logs.

---

## 2. Integration Tables Schema Reference

### 2.1 `institutional_sources`
Stores registry configuration for all external institutional systems (SIS, HRMS, and 15 Office systems).
```sql
CREATE TABLE institutional_sources (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,              -- e.g. 'OFFICE_LIBRARY_SYS'
    name VARCHAR(150) NOT NULL,                    -- Display name
    category VARCHAR(50) NOT NULL,                 -- 'REGISTRAR', 'HR', 'OFFICE'
    office_id INT NULL,                            -- Target office FK (1-15)
    integration_type VARCHAR(50) DEFAULT 'INTERNAL_SERVICE',
    base_url VARCHAR(255) NULL,
    is_active TINYINT(1) DEFAULT 1,
    status VARCHAR(50) DEFAULT 'HEALTHY',          -- 'HEALTHY', 'DEGRADED', 'DOWN'
    last_sync_at DATETIME NULL,
    last_error_at DATETIME NULL,
    last_error_message TEXT NULL,
    config_json TEXT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (office_id) REFERENCES offices(id) ON DELETE SET NULL
);
```

### 2.2 `integration_connections`
Stores network protocols, connection drivers, and encrypted credentials for each source.
```sql
CREATE TABLE integration_connections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    source_id INT NOT NULL,
    driver VARCHAR(50) DEFAULT 'mock_local',       -- 'mysql_remote', 'rest_api', 'mock_local'
    host VARCHAR(100) NULL,
    port VARCHAR(20) NULL,
    database_name VARCHAR(100) NULL,
    username VARCHAR(100) NULL,
    encrypted_credentials TEXT NULL,               -- Encrypted Bearer Token or API key
    auth_type VARCHAR(50) DEFAULT 'BEARER_TOKEN',
    timeout_seconds INT DEFAULT 10,
    retry_count INT DEFAULT 3,
    is_read_only TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (source_id) REFERENCES institutional_sources(id) ON DELETE CASCADE
);
```

### 2.3 `student_external_references`
Cross-references official Student ID (`GC/1001/18` or `GCA/1042/18`) across external systems.
```sql
CREATE TABLE student_external_references (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    source_id INT NOT NULL,
    external_student_id VARCHAR(100) NOT NULL,
    external_academic_status VARCHAR(50) NULL,
    external_program VARCHAR(100) NULL,
    sync_status VARCHAR(50) DEFAULT 'SYNCED',
    last_synced_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (source_id) REFERENCES institutional_sources(id) ON DELETE CASCADE,
    UNIQUE KEY uk_source_student (source_id, external_student_id)
);
```

### 2.4 `office_verification_snapshots`
Stores point-in-time verification results for a clearance request and office stage.
```sql
CREATE TABLE office_verification_snapshots (
    id INT AUTO_INCREMENT PRIMARY KEY,
    clearance_request_id INT NOT NULL,
    office_id INT NOT NULL,
    source_id INT NOT NULL,
    student_id_number VARCHAR(100) NOT NULL,
    verification_status VARCHAR(50) NOT NULL DEFAULT 'CLEAR', -- 'CLEAR', 'OUTSTANDING', 'UNAVAILABLE'
    obligations_count INT DEFAULT 0,
    summary_headline VARCHAR(255) NOT NULL,
    details_json TEXT NULL,
    source_system_name VARCHAR(150) NOT NULL,
    source_reference_code VARCHAR(100) NULL,
    last_sync_timestamp DATETIME DEFAULT CURRENT_TIMESTAMP,
    verified_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (clearance_request_id) REFERENCES clearance_requests(id) ON DELETE CASCADE,
    FOREIGN KEY (office_id) REFERENCES offices(id) ON DELETE CASCADE,
    FOREIGN KEY (source_id) REFERENCES institutional_sources(id) ON DELETE CASCADE,
    UNIQUE KEY uk_req_office (clearance_request_id, office_id)
);
```

### 2.5 `office_source_record_references`
Granular line items returned by source systems (e.g. individual books, fee line items, equipment loans).
```sql
CREATE TABLE office_source_record_references (
    id INT AUTO_INCREMENT PRIMARY KEY,
    snapshot_id INT NOT NULL,
    record_type VARCHAR(50) NOT NULL,              -- 'BOOK_LOAN', 'TUITION_BALANCE', etc.
    item_identifier VARCHAR(100) NOT NULL,         -- e.g. 'LIB-LN-2026-081'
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
```

### 2.6 `hr_employees`
Master staff registry synced from HRMS.
```sql
CREATE TABLE hr_employees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    hr_employee_id VARCHAR(100) NOT NULL UNIQUE,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NULL,
    phone VARCHAR(50) NULL,
    department VARCHAR(100) NOT NULL,
    position VARCHAR(100) NOT NULL,
    employment_type VARCHAR(50) DEFAULT 'Permanent',
    employment_status VARCHAR(50) DEFAULT 'ACTIVE',
    suggested_office_id INT NULL,
    user_id INT NULL,
    sync_status VARCHAR(50) DEFAULT 'SYNCED',
    department_transfer_flag TINYINT(1) DEFAULT 0,
    previous_department VARCHAR(100) NULL,
    raw_hr_data TEXT NULL,
    last_synced_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (suggested_office_id) REFERENCES offices(id) ON DELETE SET NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);
```

### 2.7 `employee_sync_history`
Immutable audit log tracking all HR sync events and department transfers.
```sql
CREATE TABLE employee_sync_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    hr_employee_id VARCHAR(100) NOT NULL,
    change_type VARCHAR(50) NOT NULL,              -- 'IMPORTED', 'DEPARTMENT_TRANSFER', 'STATUS_CHANGE'
    description TEXT NOT NULL,
    old_data_json TEXT NULL,
    new_data_json TEXT NULL,
    performed_by_user_id INT NULL,
    synced_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (performed_by_user_id) REFERENCES users(id) ON DELETE SET NULL
);
```

### 2.8 Audit & Telemetry Tables
- `integration_sync_logs`: Tracks every API/query call, duration in milliseconds, record count, and status.
- `integration_error_logs`: Traps external system failures, timeouts, and connection errors.
- `integration_health_checks`: Stores historical ping response times and availability metrics.

---

## 3. Schema Modifications to Core Tables
- `students`: Added `student_id_number` alongside `student_id_code` with automatic value synchronization.
- `users`: Added `hr_employee_id` (foreign identity reference) and `is_active` (status toggle preserving historical approval ownership).
