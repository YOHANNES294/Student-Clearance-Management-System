# SYSTEM ARCHITECTURE DOCUMENTATION
## Web-Based Clearance Management System for Global College

### 1. Architectural Style & Layered Model
The system is constructed with a clean, object-oriented Service-Oriented Model-View-Controller (MVC) architecture in PHP 8.2+:

```mermaid
flowchart TD
    Client["Browser / Mobile Client"] -->|HTTP Request| PublicFront["public/index.php (Front Controller)"]
    PublicFront --> Router["app/Router.php (URL Routing Engine)"]
    
    subgraph Middlewares
        AuthM["AuthMiddleware"]
        RoleM["RoleMiddleware"]
        CsrfM["CsrfMiddleware"]
    end
    
    Router --> Middlewares
    Middlewares --> Controllers["app/Controllers/"]
    
    subgraph Service Layer
        AuthS["AuthService"]
        ApprE["ApprovalEngine"]
        CertS["CertificateService"]
        RcptS["ReceiptService"]
        AuditS["AuditService"]
    end
    
    Controllers --> Service Layer
    Service Layer --> Models["app/Models/ & Database Service"]
    Models --> DB[("MySQL 8+ InnoDB Database")]
    
    Controllers --> Views["resources/views/ (UI Templates)"]
    Views --> Client
```

---

### 2. The 15 Sequential Office Approval Engine

The core institutional requirement enforces that all clearance requests must pass through exactly 15 designated offices in strict numerical order:

```mermaid
sequenceDiagram
    autonumber
    actor S as Student
    actor O1 as 1. Record Office
    actor O2 as 2. Cash Officer
    actor O3_14 as 3-14. Sequential Offices
    actor O15 as 15. Registrar Office Head
    participant DB as MySQL Database
    participant QR as Verification Service

    S->>DB: Submit Clearance Request with Payment Receipt
    Note over DB: Creates request & 15 Approval records<br/>Step 1 = PENDING, Steps 2-15 = LOCKED
    O1->>DB: Reviews receipt & Approves Step 1
    Note over DB: Step 1 = APPROVED<br/>Step 2 = PENDING
    O2->>DB: Reviews payment slip & Approves Step 2
    Note over DB: Step 2 = APPROVED<br/>Step 3 = PENDING
    O3_14->>DB: Offices 3 through 14 Approve sequentially
    O15->>DB: Approves Step 15
    Note over DB: Request status -> COMPLETED<br/>Auto-generates Certificate & Token
    DB->>QR: Generate Public QR verification token
    S->>DB: Downloads / Prints Official Certificate
```

---

### 3. Security Architecture
1. **Password Security**: Passwords are never stored in plain text. Hashed using `PASSWORD_DEFAULT` (Bcrypt) with automated re-hashing support.
2. **Brute-Force & Rate-Limiting**: Accounts are automatically locked for 15 minutes after 5 consecutive failed login attempts.
3. **Cross-Site Request Forgery (CSRF)**: A cryptographically secure 64-character token is bound to each session and validated on all state-changing HTTP methods (`POST`, `PUT`, `DELETE`).
4. **SQL Injection Defense**: 100% of queries use PDO parameterized prepared statements.
5. **Private Storage Security**: Uploaded payment receipts and internal files are stored outside the document root (`storage/receipts/`) and streamed strictly through authorized controllers with MIME validation.
6. **Public Privacy Protection**: Public QR code verification confirms validity and student name without disclosing sensitive student ID codes, contact numbers, or internal approval comments.

---

### 4. Multilingual & i18n Subsystem
The application supports seamless runtime switching between three institutional languages:
- **English** (`en`)
- **Amharic / አማርኛ** (`am`)
- **Afaan Oromoo** (`om`)

Translations are stored in structured associative dictionary arrays (`resources/languages/{locale}.php`) and resolved via the helper `__('key')` or `I18n::trans('key')`. The selected preference is remembered across user sessions and persisted to database profiles.
