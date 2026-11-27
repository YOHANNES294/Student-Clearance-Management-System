# Global College Ambo — HR Management System Integration Guide

## 1. Overview
The **Human Resource Management System (HRMS)** serves as the single authoritative source of employee identity, active employment status, job positions, and department assignments for Global College.

The Clearance Platform communicates with the HRMS via secure REST API endpoints and read-only institutional data connections.

---

## 2. Two Employee Registration Methods

### Method A: Manual Employee Registration by Clearance Admin
Located at: `/admin/employees/create`
- Used when onboarding individual faculty or staff members directly.
- **Pre-Validation & Duplicate Check**:
  - The system checks `hr_employee_id` against the existing roster. Duplicate IDs are strictly rejected before writing to the database.
  - Email uniqueness is validated across both the HR employee roster and the user accounts table.
- **Audit Logging**: Every manual registration is recorded in `employee_sync_history` with the administrator's ID and timestamp.

### Method B: Automatic HR Synchronization
Located at: `/admin/employees` (via **"Sync from HRMS Now"** or automated cron)
- Endpoint: `GET /api/v1/employees`
- Connects using secure Bearer Token authentication.
- Retrieves employee records including:
  - `hr_employee_id` (e.g. `EMP-GCA-01`)
  - `full_name`, `email`, `phone`
  - `department` (e.g. `Library Services`, `Finance Administration`)
  - `position` (e.g. `Chief College Librarian`)
  - `employment_type` (`Permanent`, `Contract`, `Seconded`)
  - `employment_status` (`ACTIVE`, `INACTIVE`, `TERMINATED`, `SUSPENDED`)
  - `suggested_office_id` (1-15)

---

## 3. Department Transfer Detection
Faculty and staff members frequently transfer between campus departments (e.g., from *Accounting & Finance* to *Management*).

When synchronization runs:
1. The incoming employee record is compared against the stored `hr_employees` entry.
2. If `new.department != existing.department`:
   - `department_transfer_flag` is set to `1`.
   - `previous_department` is preserved in the database.
   - An event of type `DEPARTMENT_TRANSFER` is logged in `employee_sync_history`.
   - A visual warning badge appears on the Admin HR Console:  
     `⚠️ Transferred from [Previous Department]`.
3. The Clearance Administrator can review the transfer and reassign the employee's clearance office role accordingly.

---

## 4. Suspension of Inactive Staff & Historical Preservation
When an employee leaves the institution, retires, or has their contract suspended:
- HRMS marks `employment_status` as `INACTIVE`, `TERMINATED`, or `SUSPENDED`.
- During sync:
  - `users.is_active` is updated to `0`. The user can no longer log in.
- **CRITICAL PRESERVATION RULE**:
  - **The user account is NEVER deleted.**
  - **All historical clearance signatures, decisions, and approval entries in `clearance_approvals` and `approval_history` remain 100% intact.**
  - Historical reports and audit logs continue to attribute past decisions to that staff member with full legal validity.

---

## 5. Office & Application Role Assignment
Role assignment is managed **exclusively by the Clearance Administrator**:
- HRMS provides authoritative employee identity and position information, but **does not dictate Clearance System security credentials or permissions**.
- From `/admin/employees`, the Administrator clicks the gear icon (`Assign Clearance Signatory Role`):
  1. Selects the target Clearance Office (Steps 1–15).
  2. Selects the application role (`office_staff`, `registrar`, or `admin`).
  3. Provides an initial username and password for first-time staff.
  4. Saves the assignment, mapping the HR employee to the clearance authentication system.

---

## 6. Real HR Sync Dashboard Statistics
The administrator console at `/admin/employees` provides live metrics:
- **Total HR Employees**: Total staff records synchronized from HRMS.
- **Active Staff**: Employees eligible for clearance operations.
- **Transfers Detected**: Staff members whose department changed and require review.
- **Assigned Signatories**: Active staff members currently provisioned with clearance portal login credentials.
