# Web-Based Student Clearance & Institutional Data Management Platform
### Global College — Ambo Campus

[![PHP Version](https://img.shields.io/badge/PHP-8.2%2B-blue.svg)](https://www.php.net/)
[![Database](https://img.shields.io/badge/Database-MySQL%208%2B%20%7C%20InnoDB%20%7C%20SQLite-orange.svg)](https://dev.mysql.com/)
[![License](https://img.shields.io/badge/License-Institutional-green.svg)]()
[![Automated Tests](https://img.shields.io/badge/QA%20Tests-143%2F143%20Passed%20(100%25)-brightgreen.svg)]()
[![Integrations](https://img.shields.io/badge/Integrations-17%20Sources%20Operational-blueviolet.svg)]()

> An enterprise-grade, integrated digital clearance platform built for **Global College, Ambo Campus**. The system centralizes the student clearance lifecycle with sequential digital approvals across all 15 authorized college offices, directly integrated with the **Registrar Student Information System (SIS)**, the **HR Management System (HRMS)**, and all **15 institutional campus office management systems**.

---

## 🏛 The 15 Mandatory Signatory Offices (Sequential Pipeline)

1. **Record Office** (Step 1) — Academic enrollment file & credentials verification
2. **Cash Officer** (Step 2) — Cashier POS & CBE bank deposit reconciliation
3. **Registrar Grade Encoder** (Step 3) — Modular credits (144+ ECTS) & incomplete grades
4. **Finance / Accountant** (Step 4) — Tuition ledger & outstanding fee balances
5. **Finance Head** (Step 5) — Executive financial audit & cost-sharing verification
6. **Administration / Finance** (Step 6) — Institutional asset registry & student ID surrender
7. **Library Chief** (Step 7) — Global College Library System (loans, returns, overdue, fines)
8. **General Store** (Step 8) — Laboratory equipment, materials & workshop inventory
9. **Human Resource** (Step 9) — Student work-study employment contracts & obligations
10. **Department Head** (Step 10) — Academic department laboratory & thesis clearance (*Strict Department Isolation*)
11. **Academic President** (Step 11) — Academic commission & senate degree endorsement
12. **Legal Service** (Step 12) — Confidential disciplinary records & liability holds
13. **Student Support** (Step 13) — Hostel room inspection & dormitory key inventory
14. **College President** (Step 14) — Institutional executive sign-off & presidential seal
15. **Registrar Office Head** (Step 15) — Final clearance certification & cryptographic QR generation

---

## ⚡ Master Institutional Integrations

### 1. Registrar / Student Information System (SIS)
- Validates official Student ID (e.g., `GCA/1042/18`, `GC/1001/18`) as primary external identity reference.
- Normalizes Student IDs and prevents matching based on name alone.
- Synchronizes cross-references via `student_external_references`.

### 2. HR Management System (HRMS)
- **Method A**: Manual Employee Registration by Clearance Admin with instant HR duplicate checking.
- **Method B**: Automatic HR Synchronization via secure Bearer Token REST API.
- **Department Transfer Detection**: Flags transferred personnel (`department_transfer_flag = 1`), logs previous department, and prompts admin for office reassignment.
- **Inactive Staff Suspension**: Automatically suspends login access (`is_active = 0`) for retired/departed staff while **strictly preserving 100% of historical approval signatures and audit entries**.
- **Role & Office Assignment**: Exclusively governed by the Clearance Administrator (`/admin/employees`).

### 3. All 15 Office Management Systems
- Live querying of office holds, unreturned equipment, books, and fee balances.
- **Library Integration Example**: Queries *Global College Library Management System* for `GCA/1042/18`:
  - Retrieves *Database Systems* (Overdue; fine: `75.00 ETB`) and *Software Engineering* (Returned).
  - Displays `LIBRARY CLEARANCE: OUTSTANDING (1 unreturned book(s) or unpaid fines)`.
  - For cleared students: `NO BORROWED BOOKS OR OUTSTANDING LIBRARY OBLIGATIONS.`
- **Real-Time Live Refresh**: Signatory officers can click **"Refresh Verification"** on demand.
- **Strict Data Isolation**: Backend policy blocks officers from seeing confidential records belonging to other offices.
- **Fail-Safe Security**: System unavailability strictly produces `UNAVAILABLE` status; never a silent clear.

---

## 🌐 Multilingual Ethiopian Localization
Full native support with real-time in-session switching across:
- **English** (Master Language Pack)
- **አማርኛ / Amharic** (Ethiopic Script)
- **Afaan Oromoo** (Official Qubee Latin Orthography)

---

## 🔒 Enterprise Security & Verification
- **Cryptographic Clearance Certificates**: SHA-256 digital signature seal on graduation, withdrawal, and transfer certificates.
- **Anti-Forgery SVG QR Codes**: High-contrast, zero-dependency pure PHP vector QR codes linking to `/verify/{token}`.
- **Brute-Force Lockout**: 5 failed login attempts enforce a 15-minute account lock.
- **CSRF & SQL Injection Immunity**: Strict CSRF tokens on all state-altering requests and 100% PDO prepared statements.

---

## 🧪 Comprehensive Automated QA & Integration Test Suite

The platform includes two extensive test runners with **143 tests passing (100% pass rate)**:

```bash
# 1. Run Core Clearance State Machine & QA Suite (60 Tests)
php tests/run_tests.php

# 2. Run Institutional Integrations & HR Sync Suite (83 Tests)
php tests/run_integration_tests.php
```

---

## 👥 Default Demo Accounts

| Role | Username | Password | Assigned Office Stage |
|---|---|---|---|
| **Administrator** | `admin` | `Admin@12345` | Global Clearance Console |
| **Registrar Head** | `registrar` | `Registrar@12345` | Step 15: Registrar Office Head |
| **Record Office** | `staff_record` | `Staff@12345` | Step 1: Record Office |
| **Library Chief** | `staff_library` | `Staff@12345` | Step 7: Library Chief |
| **CS Dept Head** | `staff_depthead_cs` | `Staff@12345` | Step 10: Department Head (CS) |
| **Student** | `student1` | `Student@12345` | Graduating Student |

---

## 📚 Complete Technical Documentation

- [IMPLEMENTATION_PLAN.md](file:///c:/Users/Yoni/Documents/Repository%20Project/SCMSAG/IMPLEMENTATION_PLAN.md) — Strategic roadmap and execution blueprint
- [INSTITUTIONAL_DATA_INTEGRATION.md](file:///c:/Users/Yoni/Documents/Repository%20Project/SCMSAG/INSTITUTIONAL_DATA_INTEGRATION.md) — Connector specifications and verification model
- [HR_INTEGRATION_GUIDE.md](file:///c:/Users/Yoni/Documents/Repository%20Project/SCMSAG/HR_INTEGRATION_GUIDE.md) — Staff sync, department transfers, and suspensions
- [DATABASE_DESIGN.md](file:///c:/Users/Yoni/Documents/Repository%20Project/SCMSAG/DATABASE_DESIGN.md) — Complete DDL schema and entity relationships
- [SYSTEM_ARCHITECTURE.md](file:///c:/Users/Yoni/Documents/Repository%20Project/SCMSAG/SYSTEM_ARCHITECTURE.md) — Mermaid architecture and sequence diagrams
- [SECURITY_DESIGN.md](file:///c:/Users/Yoni/Documents/Repository%20Project/SCMSAG/SECURITY_DESIGN.md) — Data isolation and defense-in-depth model
- [TESTING_REPORT.md](file:///c:/Users/Yoni/Documents/Repository%20Project/SCMSAG/TESTING_REPORT.md) — 143/143 QA and integration test verification report
- [USER_GUIDE.md](file:///c:/Users/Yoni/Documents/Repository%20Project/SCMSAG/USER_GUIDE.md) — Student, Office Signatory, and Admin guides
- [DEPLOYMENT_GUIDE.md](file:///c:/Users/Yoni/Documents/Repository%20Project/SCMSAG/DEPLOYMENT_GUIDE.md) — Production Nginx/Apache and server deployment
