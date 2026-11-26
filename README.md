# Web-Based Clearance Management System for Global College (Ambo Campus)

[![PHP Version](https://img.shields.io/badge/PHP-8.2%2B-blue.svg)](https://www.php.net/)
[![Database](https://img.shields.io/badge/Database-MySQL%208%2B%20%7C%20InnoDB-orange.svg)](https://dev.mysql.com/)
[![License](https://img.shields.io/badge/License-Institutional-green.svg)]()
[![Tests](https://img.shields.io/badge/QA%20Tests-60%2F60%20Passed-brightgreen.svg)]()

> A robust, database-driven, secure full-stack web application designed to digitize and automate the student clearance lifecycle for Global College (Ambo Campus). It replaces physical paper clearance forms with sequential digital approvals across 15 authorized offices, tracks real-time progress, facilitates formal appeals, and generates tamper-evident, QR-verifiable clearance certificates.

---

## 🏛 The 15 Mandatory Signatory Offices (Sequential Order)

1. **Record Office** (Step 1)
2. **Cash Officer** (Step 2)
3. **Registrar Grade Encoder** (Step 3)
4. **Finance / Accountant** (Step 4)
5. **Finance Head** (Step 5)
6. **Administration / Finance** (Step 6)
7. **Library Chief** (Step 7)
8. **General Store** (Step 8)
9. **Human Resource** (Step 9)
10. **Department Head** (Step 10 - *restricted to students within staff's department*)
11. **Academic President** (Step 11)
12. **Legal Service** (Step 12)
13. **Student Support** (Step 13)
14. **President** (Step 14)
15. **Registrar Office Head** (Step 15 - *triggers certificate generation*)

---

## 🚀 Key System Features

- **3 Clearance Classifications**:
  - Graduation Clearance
  - Withdrawal Clearance
  - Transfer Clearance
- **Atomic Sequential Approval Engine**:
  - Step $K+1$ is strictly locked until Step $K$ signs off.
  - Out-of-sequence approvals are rejected at both controller and database transaction layers.
  - Rejections halt progression, record mandatory explanations, and alert students.
  - Resubmission reopens the rejected stage while preserving complete historical decisions in immutable audit logs.
- **Formal Appeal Workflow**:
  - Students can formally appeal rejections with supporting documents.
  - Executive review and decision by the Registrar Office Head.
  - Approved appeals reopen the rejected stage without skipping subsequent reviews.
- **Certificate Issuance & Public QR Verification**:
  - Certificates are generated only when all 15 offices have approved.
  - Includes high-contrast pure-PHP SVG QR code pointing to public verification endpoint.
  - Public verification displays student name, clearance type, and validity status while strictly protecting private student IDs and receipts.
  - Administrators can revoke certificates with recorded justification.
- **Role-Based Access Control (RBAC)**:
  - Student, Office Staff, Department Head, Registrar, and Administrator portals.
- **Enterprise Security**:
  - Bcrypt / Argon2id password hashing with account lockout (15 minutes after 5 failed attempts).
  - CSRF token verification on all mutation requests.
  - 100% PDO prepared statements for SQL injection prevention.
  - Private document storage (`storage/receipts/`) with MIME type checking.
- **Multilingual Support (3 Languages)**:
  - English (`en`)
  - Amharic / አማርኛ (`am`)
  - Afaan Oromoo (`om`)
- **Registrar & Executive Analytics**:
  - Processing latency analytics (average hours to clear).
  - Identification of the Slowest Office / bottleneck.
  - Real-time monthly trends, clearance by type, and department breakdowns.
  - One-click CSV report export.
  - Batch CSV student import with automatic account provisioning.

---

## ⚡ Quick Start Guide

### Option 1: Built-In PHP Development Server
```bash
# 1. Initialize and seed database
php database/migrate.php --seed

# 2. Run local server
php -S localhost:8000 -t public
```
Visit: [http://localhost:8000](http://localhost:8000)

### Option 2: XAMPP Deployment
1. Move repository to `C:\xampp\htdocs\SCMSAG`.
2. Import `database/schema.sql` and `database/sample_data.sql` into MySQL `global_college_clearance`.
3. Configure Apache DocumentRoot to point to `public/`.
4. Detailed setup in [DEPLOYMENT_GUIDE.md](file:///c:/Users/Yoni/Documents/Repository%20Project/SCMSAG/docs/DEPLOYMENT_GUIDE.md).

---

## 👥 Default Demo Credentials

| Role | Username | Password |
|---|---|---|
| **Administrator** | `admin` | `Admin@12345` |
| **Registrar Head** | `registrar` | `Registrar@12345` |
| **Record Office (Step 1)** | `staff_record` | `Staff@12345` |
| **Library Chief (Step 7)** | `staff_library` | `Staff@12345` |
| **CS Dept Head (Step 10)** | `staff_depthead_cs` | `Staff@12345` |
| **Student** | `student1` | `Student@12345` |

---

## 🧪 Automated QA Test Suite

To run the automated test suite covering all 60 scenarios:
```bash
php tests/run_tests.php
```

---

## 📚 Project Documentation

- [IMPLEMENTATION_PLAN.md](file:///c:/Users/Yoni/Documents/Repository%20Project/SCMSAG/docs/IMPLEMENTATION_PLAN.md)
- [must_criteria.md](file:///c:/Users/Yoni/Documents/Repository%20Project/SCMSAG/docs/must_criteria.md)
- [SYSTEM_ARCHITECTURE.md](file:///c:/Users/Yoni/Documents/Repository%20Project/SCMSAG/docs/SYSTEM_ARCHITECTURE.md)
- [DATABASE_DESIGN.md](file:///c:/Users/Yoni/Documents/Repository%20Project/SCMSAG/docs/DATABASE_DESIGN.md)
- [USER_GUIDE.md](file:///c:/Users/Yoni/Documents/Repository%20Project/SCMSAG/docs/USER_GUIDE.md)
- [TESTING_REPORT.md](file:///c:/Users/Yoni/Documents/Repository%20Project/SCMSAG/docs/TESTING_REPORT.md)
- [DEPLOYMENT_GUIDE.md](file:///c:/Users/Yoni/Documents/Repository%20Project/SCMSAG/docs/DEPLOYMENT_GUIDE.md)
