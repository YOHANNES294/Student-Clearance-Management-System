# Global College Ambo — System Architecture & Integration Model

## 1. System Overview
The **Global College Ambo Web-Based Student Clearance Management System** is built on a modular, secure, Model-View-Controller (MVC) architecture in Object-Oriented PHP 8.2+.

It federates data from the **Registrar SIS**, **HRMS**, and **15 Institutional Office Systems**, executing a strict sequential state machine while maintaining office-specific data isolation.

---

## 2. High-Level Architecture Diagram

```mermaid
graph TD
    subgraph ClientLayer["Client & User Layer"]
        Student["Student Portal<br>(Web / Mobile Browser)"]
        Signatory["Office Signatories<br>(15 Authorized Offices)"]
        Registrar["Registrar & Dean Console"]
        Admin["Clearance Administrator Console"]
        PublicVerifier["Public QR Verification<br>(Offline & Online Token Verifier)"]
    end

    subgraph AppLayer["Clearance Application Core (PHP 8.2+ MVC)"]
        Router["HTTP Router & Middleware<br>(CSRF, AuthGuard, RoleGuard)"]
        ApprovalEngine["15-Stage Sequential Approval Engine"]
        IntegrationService["Office Data Integration Service"]
        HrSync["HR Employee Sync Service"]
        CertEngine["Cryptographic Certificate & QR Generator"]
        AccessPolicy["Strict Office Access & Isolation Policy"]
    end

    subgraph DataLayer["Clearance Database Storage"]
        ClearanceDB[("MySQL 8+ / SQLite<br>Clearance DB, Snapshots & Audit")]
    end

    subgraph ExternalLayer["Authoritative Institutional Systems"]
        SIS["Registrar / SIS Database<br>(Academic Records)"]
        HRMS["HR Management System API<br>(Staff & Contracts)"]
        OfficeSys["15 Office Systems<br>(Library, Cashier, Store, etc.)"]
    end

    Student -->|Submit Request / Track| Router
    Signatory -->|Review & Sign Stage| Router
    Registrar -->|Adjudicate Appeals / Reports| Router
    Admin -->|Manage Integrations & HR| Router
    PublicVerifier -->|Verify Certificate QR| Router

    Router --> ApprovalEngine
    Router --> IntegrationService
    Router --> HrSync
    Router --> CertEngine

    ApprovalEngine --> ClearanceDB
    IntegrationService --> AccessPolicy
    AccessPolicy --> ClearanceDB
    HrSync --> ClearanceDB

    IntegrationService -->|Query Student Records| SIS
    IntegrationService -->|Query Office Holds| OfficeSys
    HrSync -->|Sync Employee Roster| HRMS
```

---

## 3. Sequential Approval State Machine Workflow

The approval process follows a strict sequential pipeline across 15 offices. No office can sign before the preceding office completes its review.

```mermaid
sequenceDiagram
    autonumber
    actor Student as Student
    participant Engine as ApprovalEngine
    participant Service as OfficeDataIntegrationService
    participant DB as Clearance Database
    participant Office1 as Office 1 (Record Office)
    participant Office7 as Office 7 (Library Chief)
    participant Office15 as Office 15 (Registrar Head)
    participant Cert as CertificateService

    Student->>Engine: Submit Clearance Request (with Receipt)
    Engine->>DB: Create Clearance Request (Status: SUBMITTED, Seq: 1)
    Engine->>DB: Create 15 Approval Stages (Stage 1: PENDING, Stages 2-15: LOCKED)
    Engine->>Service: initializeClearanceSnapshots(requestId, studentId)
    Service->>DB: Store initial verification snapshots & line items

    Note over Office1: Stage 1 is Actionable
    Office1->>Service: getVerificationForReview(requestId, Office 1)
    Service-->>Office1: Return student admission file snapshot
    Office1->>Engine: approveStage(requestId, StaffId, Comments)
    Engine->>DB: Stage 1 -> APPROVED, Stage 2 -> PENDING, Seq -> 2

    Note over Office7: Sequential progression reaches Office 7
    Office7->>Service: getVerificationForReview(requestId, Office 7)
    Service->>OfficeSys: Query Library Management System
    OfficeSys-->>Service: Return loans, overdue books, and fines
    Service-->>Office7: Display Borrowed/Returned Books & Fine (75 ETB)
    Office7->>Engine: approveStage(requestId, StaffId, Comments)
    Engine->>DB: Stage 7 -> APPROVED, Stage 8 -> PENDING, Seq -> 8

    Note over Office15: Sequential progression reaches Office 15
    Office15->>Engine: approveStage(requestId, StaffId, Comments)
    Engine->>DB: Stage 15 -> APPROVED, Request -> COMPLETED
    Engine->>Cert: generateCertificate(requestId)
    Cert->>DB: Store cryptographically hashed certificate & QR token
    Cert-->>Student: Digital Clearance Certificate Available for Download
```

---

## 4. Key Subsystems Breakdown

### 4.1 Student Identity Resolver (`StudentIdentityResolver`)
- Authoritative reference: Official Student ID (`GCA/1042/18`, `GC/1001/18`).
- Never resolves students based on name alone.
- Handles cross-system alias mapping via `student_external_references`.

### 4.2 Office Data Integration Service (`OfficeDataIntegrationService`)
- Factory coordinator for all 15 office connectors.
- Implements error boundaries with automatic fail-safe: if a connector fails, the status defaults to `UNAVAILABLE` and is logged to `integration_error_logs`.
- Stores immutable verification snapshots in `office_verification_snapshots` and individual obligations in `office_source_record_references`.

### 4.3 HR Employee Synchronization (`HrEmployeeSyncService`)
- Pulls employee roster from HR REST API.
- Automatically handles department transfers (`department_transfer_flag`).
- Suspends login access for terminated/inactive personnel while preserving 100% of historical approval signatures and audit entries.

### 4.4 Cryptographic Verification Engine (`CertificateService` & `QrCode`)
- Generates SHA-256 digital certificate hashes based on clearance metadata.
- Produces zero-dependency standalone SVG QR codes.
- Supports public online verification at `/verify/{token}` without exposing confidential student identifiers.
