# USER GUIDE
## Web-Based Clearance Management System for Global College (Ambo Campus)

### 1. Default Accounts & Credentials

| Role | Username | Default Password | Primary Portal URL |
|---|---|---|---|
| **Administrator** | `admin` | `Admin@12345` | `/admin/dashboard` |
| **Registrar Head** | `registrar` | `Registrar@12345` | `/registrar/dashboard` |
| **Record Office** | `staff_record` | `Staff@12345` | `/office/dashboard` |
| **Cash Officer** | `staff_cash` | `Staff@12345` | `/office/dashboard` |
| **Grade Encoder** | `staff_encoder` | `Staff@12345` | `/office/dashboard` |
| **Accountant** | `staff_acc` | `Staff@12345` | `/office/dashboard` |
| **Finance Head** | `staff_finhead` | `Staff@12345` | `/office/dashboard` |
| **Admin & Finance** | `staff_adminfin` | `Staff@12345` | `/office/dashboard` |
| **Library Chief** | `staff_library` | `Staff@12345` | `/office/dashboard` |
| **General Store** | `staff_store` | `Staff@12345` | `/office/dashboard` |
| **Human Resource** | `staff_hr` | `Staff@12345` | `/office/dashboard` |
| **CS Dept Head** | `staff_depthead_cs`| `Staff@12345` | `/office/dashboard` |
| **Academic President**| `staff_acadpres` | `Staff@12345` | `/office/dashboard` |
| **Legal Service** | `staff_legal` | `Staff@12345` | `/office/dashboard` |
| **Student Support** | `staff_studentsup`| `Staff@12345` | `/office/dashboard` |
| **President** | `staff_pres` | `Staff@12345` | `/office/dashboard` |
| **Registrar Office Head**| `staff_regoffice`| `Staff@12345`| `/office/dashboard` |
| **Student 1** | `student1` | `Student@12345` | `/student/dashboard` |
| **Student 2** | `student2` | `Student@12345` | `/student/dashboard` |

---

### 2. Student User Guide

#### Submitting a Clearance Request
1. Sign in with your Student ID or username (e.g. `student1`).
2. Navigate to **New Clearance Request** from the sidebar or dashboard.
3. Select the applicable **Clearance Type**:
   - *Graduation Clearance*
   - *Withdrawal Clearance*
   - *Transfer Clearance*
4. Confirm your active **Academic Year** and **Semester**.
5. Write your clearance purpose/justification statement.
6. Upload your bank deposit slip or clearance fee receipt (`.pdf`, `.jpg`, `.png`, max 5MB).
7. Tick the declaration checkbox and click **Submit Clearance Request**.

#### Tracking Clearance Progress
1. Go to **Track Clearance**.
2. An interactive 15-stage diagram illustrates the progression:
   - **Green Checkmark**: Stage approved with timestamp and signatory name.
   - **Blue Hourglass**: Stage currently under active review.
   - **Gray Padlock**: Future stages locked until prior offices sign off.
   - **Red Alert**: Stage rejected by the responsible office.

#### Resubmitting or Appealing a Rejection
- If rejected, read the mandatory rejection reason shown in the red banner.
- **Option 1: Resubmission**
  1. Settle the issue (return books, pay outstanding balance).
  2. Click **Resubmit for Review**, state your correction details, and attach the new receipt.
  3. The rejected stage reopens to PENDING.
- **Option 2: Formal Appeal**
  1. Click **File Formal Appeal to Registrar**.
  2. Explain your disagreement and provide supporting waiver documents.
  3. The Registrar Head will formally review and render an executive verdict.

#### Printing / Verifying Certificate
- Once Step 15 (Registrar Office Head) approves, your certificate is automatically authorized.
- Click **View / Print Certificate** to view the high-resolution certificate with QR code.
- Click **Print / Save as PDF** to generate an official hard copy.

---

### 3. Office Staff User Guide

#### Reviewing and Signing Requests
1. Log in with your staff account (e.g. `staff_record` or `staff_library`).
2. Your dashboard will show requests currently waiting at your specific step number.
3. Click **Review & Sign** on an actionable request.
4. Review the student's profile, department, academic term, and attached payment receipt.
5. If all obligations are settled:
   - Click **Approve Clearance Step**.
   - Enter optional notes and confirm.
   - The system automatically unlocks the next office in the sequence.
6. If the student has outstanding liabilities:
   - Click **Reject with Mandatory Explanation**.
   - Input the exact reason (e.g., "Unreturned book: Operating System Concepts (9th Ed)").
   - Confirm rejection. The student is instantly notified.

---

### 4. Registrar User Guide

#### Monitoring & Appeals
1. Sign in with the `registrar` account.
2. View the **Registrar Oversight Dashboard** for total active requests, completion velocity, and slowest office alerts.
3. Navigate to **Appeals** to review student complaints. Click **Decide Appeal** to Grant (reopening the stage) or Uphold Rejection with documented justifications.
4. Go to **Import Students** to upload class spreadsheets in CSV format.
5. Go to **Reports & Analytics** to inspect per-office latency, identify bottlenecks, and export CSV spreadsheets.

---

### 5. System Administrator Guide
1. Log in with the `admin` account.
2. Manage users, roles, and active statuses at `/admin/users`.
3. Configure office assignments at `/admin/offices` to appoint authorized staff to any of the 15 steps.
4. Process emergency password reset requests at `/admin/password-resets`.
5. Audit institutional security events at `/admin/audit-logs`.
