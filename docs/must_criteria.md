# MUST CRITERIA & NON-NEGOTIABLE ACCEPTANCE REQUIREMENTS
## Web-Based Clearance Management System for Global College

### 1. Architectural & Technology Constraints
- [x] **PHP 8.2+ Backend**: Object-oriented PHP, PDO database abstraction, strict typing where applicable.
- [x] **MySQL 8+ Database**: InnoDB engine, foreign keys with ON DELETE RESTRICT / CASCADE, indices on lookup columns.
- [x] **Zero External Runtime Dependency Blockers**: Fully runnable on XAMPP (Apache + PHP + MySQL) out of the box.
- [x] **Private Storage**: Uploaded receipts and internal documents stored outside the web public root (`storage/receipts/`) and served strictly via authorized access-controlled controllers.

### 2. Clearance Types & Workflow
- [x] **3 Clearance Types**: Graduation Clearance, Withdrawal Clearance, Transfer Clearance.
- [x] **15-Office Mandatory Sequence**:
  1. Record Office
  2. Cash Officer
  3. Registrar Grade Encoder
  4. Finance / Accountant
  5. Finance Head
  6. Administration / Finance
  7. Library Chief
  8. General Store
  9. Human Resource
  10. Department Head (*filtered by student's department*)
  11. Academic President
  12. Legal Service
  13. Student Support
  14. President
  15. Registrar Office Head
- [x] **Strict Sequence Enforcement**: No office $K+1$ may approve or view actionable requests before office $K$ approves.
- [x] **Concurrency & Atomicity**: Database transactions ensure state changes and history records are atomic and free from race conditions.
- [x] **Rejection Mechanics**: Any rejection halts the sequential progression, records mandatory justification, and alerts the student.
- [x] **Resubmission & Audit**: Original decisions are never deleted; an immutable audit trail (`approval_history`) tracks every action.

### 3. Student Clearance Submission & Receipt
- [x] **Student Submissions**: Includes Student ID, full name, department, clearance type, reason, academic year/semester, and declaration.
- [x] **Receipt Attachment**: Accepts valid JPG, PNG, PDF formats; verifies real MIME type and file size (< 5MB); generates randomized storage filenames.
- [x] **Duplicate Prevention**: Rejects duplicate active clearance requests while another is in progress.

### 4. Appeal Management
- [x] **Student Appeals**: Students can formally appeal rejected clearances with explanations and supporting documents.
- [x] **Registrar Oversight**: Only the Registrar has the authority to review and decide appeals with recorded reasons.
- [x] **Safe Stage Reopening**: Approved appeal reopens the specific rejected office without skipping prior or subsequent approvals.

### 5. Certificate & QR Verification
- [x] **Issuance Pre-condition**: Certificate generated ONLY after all 15 offices have granted approval.
- [x] **Tamper-Evident QR Code**: Contains a public verification URL with a cryptographically generated token.
- [x] **Public Verification Privacy**: Public verification page displays ONLY student name, clearance type, completion date, and validity status. Never reveals student ID, receipts, or internal comments.
- [x] **Revocation**: Registrar/Admin can revoke certificates with documented reasons; verification page shows REVOKED status.

### 6. Security & Access Control
- [x] **Authentication**: Passwords hashed using `PASSWORD_DEFAULT` / `PASSWORD_ARGON2ID`.
- [x] **Brute-Force Protection**: 5 failed login attempts locks account for 15 minutes.
- [x] **CSRF & XSS**: CSRF token validation on all state-altering requests; HTML escaping on all template output.
- [x] **Role-Based Permissions**: Distinct roles (Student, Office Staff, Department Head, Registrar, Admin) strictly separated.
- [x] **SQL Injection Immunity**: 100% prepared statements with parameterized queries.

### 7. Multilingual Support
- [x] **3 Supported Languages**: English (`en`), Amharic (`am`), Afaan Oromoo (`om`).
- [x] **Interface Localization**: UI navigation, forms, statuses, buttons, and system messages are fully translated.

### 8. Analytics & Dashboards
- [x] **Zero Mock Data**: All dashboard counts, statuses, and performance metrics calculated directly from database tables.
- [x] **Processing Metrics**: Registrar reports calculate actual average clearance duration, per-office latency, and identify the slowest office.
- [x] **CSV Student Import**: Registrar can upload student CSV batches with validation and error reporting.
