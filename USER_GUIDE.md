# Global College Ambo — User & Operations Guide

## 1. Introduction
Welcome to the **Global College Ambo Web-Based Student Clearance Management System (SCMS)**. This guide explains how to use the portal for students, office signatories, and administrators.

---

## 2. Multilingual Support
The portal supports three languages:
- **English**
- **አማርኛ (Amharic)**
- **Afaan Oromoo**

To switch languages, click the globe icon (`🌐`) in the top navigation bar and select your preferred language. The system remembers your preference across sessions.

---

## 3. Student User Guide

### 3.1 Submitting a Clearance Request
1. Log in with your institutional student credentials (e.g., Student ID `GC/1001/18` or assigned username).
2. From the Student Portal dashboard, click **"New Clearance Request"**.
3. Select your clearance type:
   - *Graduation Clearance*
   - *Withdrawal Clearance*
   - *Transfer Clearance*
4. Enter your academic year, semester, and clearance justification.
5. Upload your Commercial Bank of Ethiopia (CBE) clearance processing deposit slip.
6. Accept the institutional accuracy declaration and click **Submit Request**.
7. The system assigns a unique request number (e.g. `CR-2026-74266`) and immediately routes it to **Step 1: Record Office**.

### 3.2 Tracking Progress Across All 15 Offices
1. Navigate to **"Track Clearance"** in the sidebar.
2. View the visual progress bar showing which office currently owns the request.
3. Review status badges for each office:
   - `PENDING`: Office is currently reviewing your file.
   - `LOCKED`: Awaiting approval from preceding offices.
   - `APPROVED`: Office cleared your record.
   - `REJECTED`: Office noted an obligation that must be resolved.

### 3.3 Handling Rejections & Filing an Appeal
- If an office rejects your request, the reason is displayed clearly on your tracking screen.
- You can:
  - Resolve the issue at the office and click **Resubmit Request**.
  - If you believe the rejection was erroneous, click **"Submit Appeal"** to have the Registrar formally adjudicate your case.

### 3.4 Downloading Your Verifiable Digital Certificate
1. Once all 15 offices have approved your request, your clearance status becomes `COMPLETED`.
2. Navigate to **"My Certificates"** to view and download your official clearance certificate.
3. The certificate includes a cryptographic verification seal and an anti-forgery QR code that any third party or employer can scan to verify authenticity.

---

## 4. Office Signatory User Guide

### 4.1 Viewing Your Actionable Queue
1. Log in with your office staff credentials.
2. The dashboard displays the number of pending clearance requests currently waiting at your specific office step.
3. Click **"Actionable Requests"** to view students ready for your review.

### 4.2 Reviewing Live Institutional Records
1. Click **Review** on a student request.
2. The review screen displays:
   - Student academic details, department, and contact information.
   - Attached payment receipt (click to inspect).
   - **Institutional Records Verification Box**: Displays records automatically retrieved from your office's source system (e.g., Library loans/fines, tuition balance, equipment custody).
3. If the student has recently returned an item or settled a fine in your office's source system, click **"Refresh Verification"** to re-query the external system in real time.

### 4.3 Approving or Rejecting a Stage
- **To Approve**: Click **"Approve Clearance Step"**, enter any optional comments, and confirm. The request will automatically advance to the next sequential office.
- **To Reject**: Click **"Reject with Mandatory Explanation"**, select a rejection reason category, enter a detailed explanation for the student, and submit.

---

## 5. Clearance Administrator Guide

### 5.1 Institutional Systems Integration Console
Located at: `/admin/integrations`
- View live health status, latency, and synchronization logs for all 17 institutional systems (SIS, HRMS, and all 15 Office Systems).
- Click **"Ping All Systems"** to run a diagnostic health check across the entire campus network.
- Click **"Test"** on any individual source connector to verify connectivity.

### 5.2 HR Employee Management & Synchronization
Located at: `/admin/employees`
- **Automatic HR Sync**: Click **"Sync from HRMS Now"** to pull employee records from the central HRMS API.
- **Department Transfer Alerts**: Transferred employees are highlighted with warning badges. Review their department changes and reassign office roles as necessary.
- **Manual Employee Registration**: Click **"Manual Registration"** to add staff directly with automatic duplicate HR ID checking.
- **Assign Signatory Roles**: Click the gear icon on any employee to assign them to one of the 15 clearance offices and provision portal login credentials.
- **Suspend / Activate Staff**: Click the status toggle to disable login access for retired/departed personnel while safely preserving all historical approvals.
