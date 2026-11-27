# Global College Ambo — Institutional Data Integration Specification

## 1. Overview
The Institutional Data Integration module connects the Global College Clearance Platform to external institutional databases and APIs across the Registrar, Finance, Library, Stores, HR, Academic Departments, and Executive Administration.

---

## 2. Standard Verification Status Model
All institutional data connectors return a standardized `StudentVerificationResult` with one of the following official verification statuses:

| Status Code | Description | Visual Badge | System Action |
|-------------|-------------|--------------|---------------|
| `CLEAR` | Student has fulfilled all obligations for this office. Zero holds or balances. | Green (`badge-success`) | Office can proceed with approval. |
| `OUTSTANDING` | Student has unreturned items, unpaid fines/tuition, or missing documents. | Red (`badge-danger`) | Alert displayed; sign-off blocked or requires formal notes. |
| `UNAVAILABLE` | External source system could not be reached (network/DB error). | Amber (`badge-warning`) | **Fail-safe activated**: Cannot clear student automatically. |
| `NOT_CONFIGURED` | Source system endpoint is inactive or missing credentials. | Gray (`badge-secondary`) | Prompts administrator to configure credentials. |
| `PENDING_VERIFICATION` | Verification job scheduled or awaiting background synchronization. | Blue (`badge-info`) | Awaiting result refresh. |
| `INCOMPLETE` | Some required documentation or records are partially filed. | Orange (`badge-warning`) | Prompts student/office for missing data. |

### Strict Fail-Safe Rule
> **IMPORTANT SECURITY MANDATE:** System unavailability must **NEVER** produce a silent clear or auto-approval. If an external service is offline or throws a timeout, the verification status is strictly marked `UNAVAILABLE` and an obligation count of at least 1 is enforced until verified.

---

## 3. The 15 Office Integrations Breakdown

### Office 1 — Record Office (`OFFICE_RECORD_SYS`)
- **System**: Student Enrollment & Document Records Archive
- **Retrieved Data**: Student admission file, entrance exam credentials (EHEECE), secondary school transcript, authenticated Kebele ID.
- **Clearance Condition**: Original credentials filed and verified.

### Office 2 — Cash Office (`OFFICE_CASH_SYS`)
- **System**: Cashier POS & Commercial Bank Verification System
- **Retrieved Data**: Deposit slips, clearance fee transaction matching, cashier receipt status.
- **Clearance Condition**: Clearance processing deposit confirmed in bank register.

### Office 3 — Registrar Grade Encoder (`OFFICE_GRADE_SYS`)
- **System**: Registrar Grade & Modular Credit Database
- **Retrieved Data**: Modular credits (ECTS), curriculum completion status, missing grades, incomplete ("I") or no-grade ("NG") courses.
- **Clearance Condition**: All modular curriculum credits complete (144+ ECTS) with no outstanding incomplete grades.

### Office 4 — Finance / Accountant (`OFFICE_FINANCE_SYS`)
- **System**: Student Tuition & Accounts Receivable ERP
- **Retrieved Data**: Semester tuition balances, registration fees, payment ledger, cost-sharing ledger.
- **Clearance Condition**: Zero outstanding tuition balance.

### Office 5 — Finance Head (`OFFICE_FINANCE_HEAD_SYS`)
- **System**: Finance Executive Audit Sign-off Platform
- **Retrieved Data**: Internal audit reconciliation, high-value fee verification, cost-sharing beneficiary clearance.
- **Clearance Condition**: Internal audit sign-off confirmed.

### Office 6 — Administration / Finance (`OFFICE_ADMIN_FINANCE_SYS`)
- **System**: Institutional Assets & Administrative Property Registry
- **Retrieved Data**: Campus ID card surrender status, parking transponders, institutional keys.
- **Clearance Condition**: Physical student ID surrendered and no assigned administrative assets outstanding.

### Office 7 — Library (`OFFICE_LIBRARY_SYS`)
- **System**: Global College Library Management System
- **Retrieved Data**: Borrowed books, overdue books, returned books, unpaid library fines.
- **Clearance Condition**: Zero borrowed books and zero unpaid library fines.

#### Example Specification: Student `GCA/1042/18`
- **Queried Student ID**: `GCA/1042/18`
- **Borrowed Records**:
  1. *Database Systems: Concepts and Architecture* (Due: Oct 15, 2026; Status: `OVERDUE`; Fine: `75.00 ETB`)
  2. *Software Engineering: A Practitioner Approach* (Returned: Oct 08, 2026; Status: `CLEAR`)
- **Computed Status**: `OUTSTANDING`
- **Displayed Headline**: `LIBRARY CLEARANCE: OUTSTANDING (1 unreturned book(s) or unpaid fines)`
- **Line Items**: Displays each title, borrowing date, due date, return status, and fine amount.
- **Cleared Student Output**: If zero books borrowed: `NO BORROWED BOOKS OR OUTSTANDING LIBRARY OBLIGATIONS.`

### Office 8 — General Store (`OFFICE_STORE_SYS`)
- **System**: General Store & Campus Equipment Inventory System
- **Retrieved Data**: Electronic lab kits, physics apparatus, workshop tools, athletic uniforms.
- **Clearance Condition**: All borrowed campus equipment returned in good standing.

### Office 9 — Human Resource (`OFFICE_HR_STUDENT_SYS`)
- **System**: HR Work-Study & Student Employment Register
- **Retrieved Data**: Student work-study contracts, campus employment obligations, assigned departmental badges.
- **Clearance Condition**: Work-study timesheets verified and handover signed off.

### Office 10 — Department Head (`OFFICE_DEPT_SYS`)
- **System**: Department Academic & Laboratory Clearance Portal
- **Retrieved Data**: Senior capstone project, hardbound thesis copy, departmental lab resource custody.
- **Strict Isolation**: Enforces department isolation; Department Heads can only access students from their assigned academic department.

### Office 11 — Academic President (`OFFICE_ACADEMIC_VP_SYS`)
- **System**: Academic Vice President Executive Review System
- **Retrieved Data**: Senate degree endorsement, graduation list eligibility, academic integrity standing.
- **Clearance Condition**: Academic commission approval confirmed.

### Office 12 — Legal Service (`OFFICE_LEGAL_SYS`)
- **System**: Legal Affairs & Confidential Disciplinary Records
- **Retrieved Data**: Student disciplinary hearings, campus liability orders, ethics committee holds.
- **Confidentiality**: Strictly restricted to Legal Counsel, Clearance Admin, and College President.

### Office 13 — Student Support (`OFFICE_STUDENT_SUPPORT_SYS`)
- **System**: Student Affairs & Hostel Key Inventory System
- **Retrieved Data**: Dormitory room keys, block allocations, cafeteria registration.
- **Clearance Condition**: Hostel room inspected and keys surrendered.

### Office 14 — College President (`OFFICE_PRESIDENT_SYS`)
- **System**: College President Executive Clearance Registry
- **Retrieved Data**: Executive sign-off, institutional quality assurance, board compliance.
- **Clearance Condition**: Presidential seal affixed.

### Office 15 — Registrar Office Head (`OFFICE_REGISTRAR_HEAD_SYS`)
- **System**: Registrar Final Clearance Verification Endpoint
- **Retrieved Data**: Comprehensive review of all 14 preceding sequential approvals.
- **Clearance Condition**: 14 previous stages approved; unlocks cryptographic certificate generation and public QR verification token.

---

## 4. Verification Snapshots & Real-Time Refresh
1. **Automated Submission Snapshot**: When a clearance request is submitted, `OfficeDataIntegrationService::initializeClearanceSnapshots` automatically fetches baseline records for key offices.
2. **Review Screen Query**: When an authorized officer opens a request, `OfficeDataIntegrationService::getVerificationForReview` queries the authoritative connector and presents the data.
3. **Manual Live Refresh**: Officers can click **"Refresh Verification"** at any time to re-query the external source and update the stored snapshot.
