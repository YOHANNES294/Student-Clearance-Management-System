# IMPLEMENTATION PLAN: WEB-BASED CLEARANCE MANAGEMENT SYSTEM FOR GLOBAL COLLEGE

## 1. Executive Summary & Repository Analysis
- **Institution**: Global College (Ambo Campus)
- **Project Title**: Web-Based Student Clearance Management System
- **Current State Assessment**:
  - The repository contains the official project proposal (`Student Clearance Management system for Global Collage Ambo.pdf`).
  - No legacy source code was present; we are architecting and implementing a greenfield, production-grade, full-stack PHP 8.2+ / MySQL institutional management system.
  - The local environment has been provisioned with PHP 8.3 CLI with full extensions (`pdo_mysql`, `pdo_sqlite`, `curl`, `mbstring`, `fileinfo`, `gd`, `openssl`).
- **Core Institutional Goal**:
  - Replace error-prone, slow, lost paper clearance forms with a unified web portal.
  - Automate the mandatory 15-office sequential clearance approval flow.
  - Eliminate physical queues and student delays while giving complete auditability and traceability to staff, Department Heads, and the Registrar.
  - Provide tamper-evident, QR-verifiable clearance certificates for Graduating, Withdrawing, and Transferring students.

---

## 2. System Architecture & Directory Layout
A clean, modular, object-oriented MVC / service-layered architecture following modern PHP standards (zero external runtime dependencies required for zero-friction XAMPP deployment):

```
SCMSAG/
├── app/
│   ├── Controllers/         # HTTP request controllers (Auth, Student, Office, Registrar, Public, etc.)
│   ├── Middleware/          # AuthMiddleware, RoleMiddleware, CsrfMiddleware, SecurityHeadersMiddleware
│   ├── Models/              # Database models with PDO querying (User, Student, ClearanceRequest, Approval, etc.)
│   ├── Services/            # Core business engines (ApprovalEngine, CertificateService, AuthService, ReportService)
│   ├── Validators/          # Request validation (RequestValidator, FileUploadValidator)
│   └── Helpers/             # Translation/i18n, Session, Csrf, View helper, QrCodeGenerator
├── config/
│   ├── app.php              # App name, URL, default language, supported locales
│   ├── database.php         # PDO connection parameters (MySQL primary, SQLite test option)
│   └── security.php         # Password policies, session timeouts, rate limits, lockouts
├── database/
│   ├── migrations/          # Incremental migration runner and migration files
│   ├── seeders/             # Initial admin, 15 offices, sample departments, sample students
│   ├── schema.sql           # Complete MySQL 8+ InnoDB schema DDL
│   └── sample_data.sql      # Seed data ready for phpMyAdmin / MySQL CLI
├── public/
│   ├── assets/
│   │   ├── css/             # Custom responsive styling and Bootstrap 5
│   │   ├── js/              # Client-side workflows, Chart.js, form validations
│   │   └── images/          # College logos, badges, placeholders
│   ├── index.php            # Front controller
│   └── .htaccess            # Apache URL rewrite rules for clean URLs
├── resources/
│   ├── languages/
│   │   ├── en.php           # English translations
│   │   ├── am.php           # Amharic translations (Unicode Ethiopic)
│   │   └── om.php           # Afaan Oromoo translations
│   └── views/
│       ├── layouts/         # Base layout, student layout, staff layout, registrar layout
│       ├── auth/            # Login, password change, reset request
│       ├── student/         # Dashboard, new request, track 15 stages, appeals, certificate
│       ├── office/          # Office inbox, review student request, approve/reject modal
│       ├── registrar/       # System metrics, user mgmt, office assignments, student CSV import, appeals, reports
│       ├── certificates/    # Printable certificate template with QR
│       ├── public/          # Public QR verification view
│       └── errors/          # 403, 404, 500 error pages
├── routes/
│   └── web.php              # Definitive route registrations with method, path, controller, middleware
├── storage/
│   ├── receipts/            # Private directory for uploaded student payment receipts
│   ├── certificates/        # Generated certificate assets & verification tokens
│   └── logs/                # Audit logs and application error logs
├── tests/
│   ├── Unit/                # Unit tests for validators, security, approval engine logic
│   ├── Integration/         # End-to-end clearance lifecycle tests
│   └── run_tests.php        # CLI Test runner
├── docs/
│   ├── IMPLEMENTATION_PLAN.md
│   ├── must_criteria.md
│   ├── DATABASE_DESIGN.md
│   ├── SYSTEM_ARCHITECTURE.md
│   ├── USER_GUIDE.md
│   ├── TESTING_REPORT.md
│   └── DEPLOYMENT_GUIDE.md
├── .env.example
├── .gitignore
└── README.md
```

---

## 3. Database Design & Entity Relationships
The database utilizes MySQL 8+ InnoDB with strict foreign key constraints, UTF8MB4 charset, and proper indexing.

Key Entities:
1. `users`: ID, username, password_hash, full_name, email, phone, role (student, office_staff, registrar, admin), is_active, failed_logins, locked_until, created_at, updated_at.
2. `departments`: ID, code, name, description.
3. `offices`: ID, sequence_number (1-15), name, code, description, is_active.
4. `staff_offices`: ID, user_id (FK), office_id (FK), department_id (nullable FK for Department Head).
5. `students`: ID, user_id (FK), student_id_code (e.g., GC/1001/18), department_id (FK), program (Regular/Extension/Weekend), year_of_study, phone, admission_year.
6. `clearance_types`: ID, code (graduation, withdrawal, transfer), name, description.
7. `clearance_requests`: ID, request_number, student_id (FK), clearance_type_id (FK), reason, academic_year, semester, current_office_sequence (1-15), status (SUBMITTED, IN_PROGRESS, REJECTED, RESUBMISSION_REQUIRED, APPEAL_PENDING, APPEAL_APPROVED, APPEAL_REJECTED, COMPLETED, CANCELLED), submitted_at, completed_at.
8. `payment_receipts`: ID, clearance_request_id (FK), original_filename, stored_filename, file_size, mime_type, uploaded_at.
9. `clearance_approvals`: ID, clearance_request_id (FK), office_id (FK), sequence_number (1-15), status (LOCKED, PENDING, APPROVED, REJECTED), acted_by_user_id (nullable FK), comments, rejection_reason, decision_at, created_at.
10. `approval_history`: ID, clearance_request_id (FK), office_id (FK), action (APPROVED, REJECTED, RESUBMITTED, APPEAL_APPROVED, etc.), acted_by_user_id (FK), reason_or_comments, created_at.
11. `appeals`: ID, clearance_request_id (FK), student_id (FK), rejected_office_id (FK), student_reason, supporting_attachment, status (SUBMITTED, UNDER_REVIEW, APPROVED, REJECTED), registrar_user_id (nullable FK), registrar_decision_notes, decided_at, created_at.
12. `certificates`: ID, certificate_number, clearance_request_id (FK), student_id (FK), verification_token, qr_data_url, is_revoked, revocation_reason, issued_at.
13. `password_resets`: ID, user_id (FK), request_reason, status (PENDING, APPROVED, REJECTED), temp_password_hash, created_at, processed_at.
14. `notifications`: ID, user_id (FK), title, message, link, is_read, created_at.
15. `activity_logs`: ID, user_id (nullable FK), action, entity_type, entity_id, ip_address, user_agent, details, created_at.
16. `system_settings`: setting_key (PK), setting_value, description.

---

## 4. The 15 Offices & Mandatory Sequence
The 15 offices must be executed in this strict sequential order:
1. **Record Office** (Sequence 1)
2. **Cash Officer** (Sequence 2)
3. **Registrar Grade Encoder** (Sequence 3)
4. **Finance / Accountant** (Sequence 4)
5. **Finance Head** (Sequence 5)
6. **Administration / Finance** (Sequence 6)
7. **Library Chief** (Sequence 7)
8. **General Store** (Sequence 8)
9. **Human Resource** (Sequence 9)
10. **Department Head** (Sequence 10) - *Restricted to students matching the staff's assigned department*
11. **Academic President** (Sequence 11)
12. **Legal Service** (Sequence 12)
13. **Student Support** (Sequence 13)
14. **President** (Sequence 14)
15. **Registrar Office Head** (Sequence 15)

### Sequence State Machine Rules
- When request is submitted: 15 records are inserted. Sequence 1 is set to `PENDING`. Sequences 2–15 are initialized to `LOCKED`.
- Office $K$ ($1 \le K < 15$) Approves:
  - Office $K$ status becomes `APPROVED`.
  - Transaction locks next row; Sequence $K+1$ transitions from `LOCKED` to `PENDING`.
  - `clearance_requests.current_office_sequence` increments to $K+1$.
- Office 15 Approves:
  - Sequence 15 status becomes `APPROVED`.
  - `clearance_requests.status` becomes `COMPLETED`.
  - Certificate record is generated automatically with unique token and QR verification payload.
- Any Office $K$ Rejects:
  - Office $K$ status becomes `REJECTED` with mandatory rejection reason.
  - Overall request status becomes `REJECTED`.
  - No subsequent office can act on this request.
  - Student receives instant notification with reason and can submit an Appeal or Resubmit with corrected documentation.
- Appeal Approved by Registrar:
  - Registrar reviews student appeal and original office rejection.
  - If approved, the rejected office stage is reopened from `REJECTED` to `PENDING` (preserving audit history in `approval_history`).
  - Clearance status transitions to `IN_PROGRESS`.

---

## 5. Security & Authentication Architecture
- Password Hashing: `password_hash($pass, PASSWORD_DEFAULT)` with minimum 8 characters.
- Session Management: `session_regenerate_id(true)` upon login, HTTP-only secure cookie parameters, idle timeout (30 minutes).
- Account Lockout: 5 consecutive failed login attempts locks account for 15 minutes.
- CSRF Protection: Cryptographically secure CSRF token per session verified on every POST/PUT/DELETE request.
- Role-Based Access Control (RBAC): Enforced by middleware and model policies for Student, Office Staff, Department Head, Registrar, and Admin.
- File Security: Receipts stored in `storage/receipts/` outside document root; served only through an authenticated, authorized stream endpoint with MIME verification and randomized server filenames.
- Injection Protection: 100% PDO prepared statements with bound parameters.
- XSS Prevention: `htmlspecialchars()` sanitization on all output views.

---

## 6. Multilingual Architecture
Supports three languages:
1. `en` - English (Default)
2. `am` - Amharic (አማርኛ)
3. `om` - Afaan Oromoo

Language files contain keyed translation arrays. A session/cookie selector allows instantaneous switching on any screen.

---

## 7. Milestones & Work Breakdown
- **M01**: Repository Inspection, Planning, Must Criteria, and Docs
- **M02**: Foundation (Environment, Routing, Layouts, Database & Migrations, Error Handling)
- **M03**: Authentication, RBAC, Sessions, Password Change & Reset Workflow
- **M04**: Student, Department, Office, and Staff Management + CSV Import
- **M05**: Clearance Request Submission, Receipt Upload & Validation
- **M06**: Sequential Approval Engine (15-stage state machine, transactions, audit logging)
- **M07**: Appeal Management (Student submission, Registrar review & decision)
- **M08**: Certificate Generation, PDF / Print Layout & Public QR Verification
- **M09**: Role-Specific Dashboards & Database-Driven Real-time Notifications
- **M10**: Analytics, Reports (Processing Times, Slowest Office), and i18n
- **M11**: Security & Quality Assurance Test Suite Execution
- **M12**: Final Documentation, Deployment Guide, and Delivery Report
