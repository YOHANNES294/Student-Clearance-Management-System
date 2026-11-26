# DATABASE DESIGN DOCUMENTATION
## Web-Based Clearance Management System for Global College (Ambo Campus)

### 1. Database Architecture & RDBMS Specification
- **Engine**: MySQL 8.0+ / InnoDB
- **Character Set**: `utf8mb4`
- **Collation**: `utf8mb4_unicode_ci`
- **Integrity**: Enforced Foreign Key Constraints (`ON DELETE CASCADE`, `ON DELETE RESTRICT`, `ON DELETE SET NULL`)
- **Isolation & Concurrency**: Read Committed / Repeatable Read transactions with row-level locking (`FOR UPDATE`) for approval workflows and sequence transitions.

---

### 2. Entity-Relationship Model (Mermaid Diagram)

```mermaid
erDiagram
    users ||--o{ students : "profile of"
    users ||--o{ staff_offices : "assigned to"
    users ||--o{ activity_logs : "performed"
    users ||--o{ notifications : "receives"
    users ||--o{ password_reset_requests : "requests"
    
    departments ||--o{ students : "enrolls"
    departments ||--o{ staff_offices : "scopes dept head"
    
    offices ||--o{ staff_offices : "has staff"
    offices ||--o{ clearance_approvals : "signs at step"
    offices ||--o{ appeals : "rejected at"
    
    clearance_types ||--o{ clearance_requests : "categorizes"
    
    students ||--o{ clearance_requests : "submits"
    students ||--o{ certificates : "awarded"
    students ||--o{ appeals : "files"
    students ||--o{ clearance_resubmissions : "resubmits"
    
    clearance_requests ||--|| payment_receipts : "contains"
    clearance_requests ||--|{ clearance_approvals : "has 15 stages"
    clearance_requests ||--o{ approval_history : "audits"
    clearance_requests ||--o{ appeals : "appealed in"
    clearance_requests ||--o| certificates : "generates upon 15th approval"
```

---

### 3. Entity Dictionary & Table Schemas

#### `users`
| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | INT UNSIGNED | PK, AUTO_INCREMENT | Unique user identifier |
| `username` | VARCHAR(80) | UNIQUE, NOT NULL | Account login username or student ID |
| `password_hash` | VARCHAR(255) | NOT NULL | Argon2id / Bcrypt password hash |
| `full_name` | VARCHAR(150) | NOT NULL | User legal name |
| `email` | VARCHAR(150) | UNIQUE, NULL | Institutional email address |
| `phone` | VARCHAR(30) | NULL | Contact mobile number |
| `role` | ENUM | NOT NULL | `admin`, `registrar`, `office_staff`, `student` |
| `is_active` | TINYINT(1) | DEFAULT 1 | Active account status flag |
| `failed_logins` | INT UNSIGNED | DEFAULT 0 | Failed login attempt counter |
| `locked_until` | DATETIME | NULL | Timestamp until brute-force lock expires |
| `must_change_password` | TINYINT(1) | DEFAULT 0 | Forces password reset on next login |
| `preferred_language` | VARCHAR(10) | DEFAULT 'en' | User interface locale (`en`, `am`, `om`) |
| `created_at` | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Account creation timestamp |

#### `offices` (The 15 Mandatory Signatory Offices)
| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | INT UNSIGNED | PK, AUTO_INCREMENT | Office primary key |
| `sequence_number` | INT UNSIGNED | UNIQUE, NOT NULL | Mandatory sequence order (1 to 15) |
| `code` | VARCHAR(50) | UNIQUE, NOT NULL | Unique programmatic code slug |
| `name` | VARCHAR(150) | NOT NULL | Official institutional office name |
| `description` | VARCHAR(255) | NULL | Functional mandate description |
| `is_active` | TINYINT(1) | DEFAULT 1 | Office active status |

#### `clearance_requests`
| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | INT UNSIGNED | PK, AUTO_INCREMENT | Request primary key |
| `request_number` | VARCHAR(50) | UNIQUE, NOT NULL | Human-readable tracking number (e.g. `CR-2026-98124`) |
| `student_id` | INT UNSIGNED | FK -> `students.id` | Student applicant |
| `clearance_type_id` | INT UNSIGNED | FK -> `clearance_types.id` | Graduation, Withdrawal, or Transfer |
| `academic_year` | VARCHAR(20) | NOT NULL | Academic year (e.g. `2026/2027`) |
| `semester` | VARCHAR(20) | NOT NULL | Active semester (e.g. `Semester II`) |
| `reason` | TEXT | NOT NULL | Student's stated reason for clearance |
| `current_office_sequence` | INT UNSIGNED | DEFAULT 1 | Active approval step (1 to 15) |
| `status` | ENUM | NOT NULL | `SUBMITTED`, `IN_PROGRESS`, `REJECTED`, `RESUBMISSION_REQUIRED`, `APPEAL_PENDING`, `COMPLETED`, `CANCELLED` |
| `submitted_at` | DATETIME | NOT NULL | Request submission timestamp |
| `completed_at` | DATETIME | NULL | Timestamp when 15th office approved |

#### `clearance_approvals`
| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | INT UNSIGNED | PK, AUTO_INCREMENT | Approval stage identifier |
| `clearance_request_id` | INT UNSIGNED | FK -> `clearance_requests.id` | Parent clearance request |
| `office_id` | INT UNSIGNED | FK -> `offices.id` | Associated signatory office |
| `sequence_number` | INT UNSIGNED | NOT NULL | Office sequence (1-15) |
| `status` | ENUM | NOT NULL | `LOCKED`, `PENDING`, `APPROVED`, `REJECTED` |
| `acted_by_user_id` | INT UNSIGNED | FK -> `users.id`, NULL | Staff member who approved or rejected |
| `comments` | TEXT | NULL | Staff verification notes |
| `rejection_reason` | TEXT | NULL | Mandatory explanation if rejected |
| `decision_at` | DATETIME | NULL | Timestamp of decision |

#### `certificates`
| Column | Type | Constraints | Description |
|---|---|---|---|
| `id` | INT UNSIGNED | PK, AUTO_INCREMENT | Certificate primary key |
| `certificate_number` | VARCHAR(80) | UNIQUE, NOT NULL | Official certificate reference (`GC-CERT-YYYY-XXXXX`) |
| `clearance_request_id` | INT UNSIGNED | UNIQUE, FK -> `clearance_requests.id` | Completed request |
| `student_id` | INT UNSIGNED | FK -> `students.id` | Student recipient |
| `verification_token` | VARCHAR(64) | UNIQUE, NOT NULL | 64-character cryptographically secure token |
| `is_revoked` | TINYINT(1) | DEFAULT 0 | Revocation flag |
| `revocation_reason` | TEXT | NULL | Mandatory revocation justification |
| `issued_at` | DATETIME | NOT NULL | Date and time of certificate generation |
