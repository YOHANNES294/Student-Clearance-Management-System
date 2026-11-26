-- Global College Clearance Management System
-- Initial Seed Data

-- 1. Roles
INSERT INTO `roles` (`id`, `slug`, `name`, `description`) VALUES
(1, 'admin', 'System Administrator', 'Overall technical and user management'),
(2, 'registrar', 'Registrar / Admin', 'Student clearance oversight, appeal decisions, reports'),
(3, 'office_staff', 'Office Staff Signer', 'Authorized signatory for an assigned college office'),
(4, 'student', 'Student', 'Enrolled student seeking clearance');

-- 2. Departments
INSERT INTO `departments` (`id`, `code`, `name`, `description`) VALUES
(1, 'CS', 'Computer Science', 'Department of Computer Science and Information Technology'),
(2, 'ACF', 'Accounting & Finance', 'Department of Accounting and Finance'),
(3, 'MGT', 'Management', 'Department of Business Management'),
(4, 'BA', 'Business Administration', 'Department of Business Administration');

-- 3. The 15 Offices in Exact College Order
INSERT INTO `offices` (`id`, `sequence_number`, `code`, `name`, `description`, `is_active`) VALUES
(1, 1, 'record_office', 'Record Office', 'Maintains student admission, files, and academic records', 1),
(2, 2, 'cash_officer', 'Cash Officer', 'Verifies student payment receipts and registration receipts', 1),
(3, 3, 'registrar_grade_encoder', 'Registrar Grade Encoder', 'Confirms student grades, transcript encoding, and completeness', 1),
(4, 4, 'finance_accountant', 'Finance / Accountant', 'Audits student account balances, semester fees, and dues', 1),
(5, 5, 'finance_head', 'Finance Head', 'Approves overall financial clearance status', 1),
(6, 6, 'admin_finance', 'Administration / Finance', 'Institutional asset verification and clearance', 1),
(7, 7, 'library_chief', 'Library Chief', 'Verifies borrowed books, lost items, and library returns', 1),
(8, 8, 'general_store', 'General Store', 'Confirms return of lab equipment, tools, and campus property', 1),
(9, 9, 'human_resource', 'Human Resource', 'Staff and institutional record cross-check', 1),
(10, 10, 'department_head', 'Department Head', 'Departmental clearance (project submissions, labs, department dues)', 1),
(11, 11, 'academic_president', 'Academic President', 'Academic leadership approval', 1),
(12, 12, 'legal_service', 'Legal Service', 'Ensures no pending institutional or disciplinary disputes', 1),
(13, 13, 'student_support', 'Student Support', 'Counseling, dormitory, and student services clearance', 1),
(14, 14, 'president', 'President', 'Executive leadership clearance endorsement', 1),
(15, 15, 'registrar_office_head', 'Registrar Office Head', 'Final registrar clearance sign-off and certificate authorization', 1);

-- 4. Clearance Types
INSERT INTO `clearance_types` (`id`, `code`, `name`, `description`, `is_active`) VALUES
(1, 'graduation', 'Graduation Clearance', 'Mandatory clearance for students graduating from degree/diploma programs', 1),
(2, 'withdrawal', 'Withdrawal Clearance', 'Official clearance for students withdrawing temporarily or permanently', 1),
(3, 'transfer', 'Transfer Clearance', 'Clearance for students transferring to another campus or university', 1);

-- 5. Users
-- Default Passwords:
-- Admin: Admin@12345
-- Registrar: Registrar@12345
-- Staff: Staff@12345
-- Students: Student@12345

INSERT INTO `users` (`id`, `username`, `password_hash`, `full_name`, `email`, `phone`, `role`, `is_active`, `must_change_password`, `preferred_language`) VALUES
(1, 'admin', '$2y$10$pCySEdhDh.crK/jXc1uzOeg2kMjnZjct0GwrfoBoHZ/XiPy5/6vL6', 'Global College Administrator', 'admin@globalcollege.edu.et', '+251911000001', 'admin', 1, 0, 'en'),
(2, 'registrar', '$2y$10$.abixkQMPK4JVyQ6MJuasOQEi/4VcfgZa6LfgOZUMb0viZEC.Cjwa', 'Registrar Head Ambo', 'registrar@globalcollege.edu.et', '+251911000002', 'registrar', 1, 0, 'en'),

-- 15 Office Staff Accounts
(3, 'staff_record', '$2y$10$G9lTKdVMXF1yZ5.InI.O7.s32GVqbKpZQSE8XTnWg0gsto6F7qlJC', 'Abebe Kebede (Record)', 'record@globalcollege.edu.et', '+251911100001', 'office_staff', 1, 0, 'en'),
(4, 'staff_cash', '$2y$10$G9lTKdVMXF1yZ5.InI.O7.s32GVqbKpZQSE8XTnWg0gsto6F7qlJC', 'Chaltu Desta (Cashier)', 'cashier@globalcollege.edu.et', '+251911100002', 'office_staff', 1, 0, 'en'),
(5, 'staff_encoder', '$2y$10$G9lTKdVMXF1yZ5.InI.O7.s32GVqbKpZQSE8XTnWg0gsto6F7qlJC', 'Derartu Tola (Grade Encoder)', 'encoder@globalcollege.edu.et', '+251911100003', 'office_staff', 1, 0, 'en'),
(6, 'staff_acc', '$2y$10$G9lTKdVMXF1yZ5.InI.O7.s32GVqbKpZQSE8XTnWg0gsto6F7qlJC', 'Fikru Bekele (Accountant)', 'accountant@globalcollege.edu.et', '+251911100004', 'office_staff', 1, 0, 'en'),
(7, 'staff_finhead', '$2y$10$G9lTKdVMXF1yZ5.InI.O7.s32GVqbKpZQSE8XTnWg0gsto6F7qlJC', 'Genet Assefa (Finance Head)', 'financehead@globalcollege.edu.et', '+251911100005', 'office_staff', 1, 0, 'en'),
(8, 'staff_adminfin', '$2y$10$G9lTKdVMXF1yZ5.InI.O7.s32GVqbKpZQSE8XTnWg0gsto6F7qlJC', 'Haile Mariam (Admin & Finance)', 'adminfin@globalcollege.edu.et', '+251911100006', 'office_staff', 1, 0, 'en'),
(9, 'staff_library', '$2y$10$G9lTKdVMXF1yZ5.InI.O7.s32GVqbKpZQSE8XTnWg0gsto6F7qlJC', 'Kalkidan Worku (Library Chief)', 'library@globalcollege.edu.et', '+251911100007', 'office_staff', 1, 0, 'en'),
(10, 'staff_store', '$2y$10$G9lTKdVMXF1yZ5.InI.O7.s32GVqbKpZQSE8XTnWg0gsto6F7qlJC', 'Lema Gudeta (Store Keeper)', 'store@globalcollege.edu.et', '+251911100008', 'office_staff', 1, 0, 'en'),
(11, 'staff_hr', '$2y$10$G9lTKdVMXF1yZ5.InI.O7.s32GVqbKpZQSE8XTnWg0gsto6F7qlJC', 'Mulugeta Tesfaye (HR Officer)', 'hr@globalcollege.edu.et', '+251911100009', 'office_staff', 1, 0, 'en'),
(12, 'staff_depthead_cs', '$2y$10$G9lTKdVMXF1yZ5.InI.O7.s32GVqbKpZQSE8XTnWg0gsto6F7qlJC', 'Dr. Gemechu Berhanu (CS Dept Head)', 'cshead@globalcollege.edu.et', '+251911100010', 'office_staff', 1, 0, 'en'),
(13, 'staff_acadpres', '$2y$10$G9lTKdVMXF1yZ5.InI.O7.s32GVqbKpZQSE8XTnWg0gsto6F7qlJC', 'Dr. Rahel Girma (Academic VP)', 'acadpres@globalcollege.edu.et', '+251911100011', 'office_staff', 1, 0, 'en'),
(14, 'staff_legal', '$2y$10$G9lTKdVMXF1yZ5.InI.O7.s32GVqbKpZQSE8XTnWg0gsto6F7qlJC', 'Seifu Hailu (Legal Officer)', 'legal@globalcollege.edu.et', '+251911100012', 'office_staff', 1, 0, 'en'),
(15, 'staff_studentsup', '$2y$10$G9lTKdVMXF1yZ5.InI.O7.s32GVqbKpZQSE8XTnWg0gsto6F7qlJC', 'Tigist Alemayehu (Student Support)', 'studentsup@globalcollege.edu.et', '+251911100013', 'office_staff', 1, 0, 'en'),
(16, 'staff_pres', '$2y$10$G9lTKdVMXF1yZ5.InI.O7.s32GVqbKpZQSE8XTnWg0gsto6F7qlJC', 'Prof. Demissew Negash (President)', 'president@globalcollege.edu.et', '+251911100014', 'office_staff', 1, 0, 'en'),
(17, 'staff_regoffice', '$2y$10$G9lTKdVMXF1yZ5.InI.O7.s32GVqbKpZQSE8XTnWg0gsto6F7qlJC', 'Wondwosen Tadesse (Registrar Office Head)', 'regoffice@globalcollege.edu.et', '+251911100015', 'office_staff', 1, 0, 'en'),

-- Sample Student Accounts
(18, 'student1', '$2y$10$jOOWnGoTVeP7hna4WEHjBesdOD3sDf9geGwy8g4Hs4KSac4LId486', 'Tolosa Abera', 'tolosa.abera@student.globalcollege.edu.et', '+251922000001', 'student', 1, 0, 'en'),
(19, 'student2', '$2y$10$jOOWnGoTVeP7hna4WEHjBesdOD3sDf9geGwy8g4Hs4KSac4LId486', 'Bethlehem Mekonnen', 'bethlehem@student.globalcollege.edu.et', '+251922000002', 'student', 1, 0, 'en'),
(20, 'student3', '$2y$10$jOOWnGoTVeP7hna4WEHjBesdOD3sDf9geGwy8g4Hs4KSac4LId486', 'Obsa Feyisa', 'obsa@student.globalcollege.edu.et', '+251922000003', 'student', 1, 0, 'en');

-- 6. Office Staff Assignments
INSERT INTO `staff_offices` (`user_id`, `office_id`, `department_id`) VALUES
(3, 1, NULL),   -- Record Office
(4, 2, NULL),   -- Cash Officer
(5, 3, NULL),   -- Registrar Grade Encoder
(6, 4, NULL),   -- Finance / Accountant
(7, 5, NULL),   -- Finance Head
(8, 6, NULL),   -- Administration / Finance
(9, 7, NULL),   -- Library Chief
(10, 8, NULL),  -- General Store
(11, 9, NULL),  -- Human Resource
(12, 10, 1),    -- Department Head for Computer Science (Dept ID: 1)
(13, 11, NULL), -- Academic President
(14, 12, NULL), -- Legal Service
(15, 13, NULL), -- Student Support
(16, 14, NULL), -- President
(17, 15, NULL); -- Registrar Office Head

-- 7. Students Profile Records
INSERT INTO `students` (`id`, `user_id`, `student_id_code`, `department_id`, `program`, `year_of_study`, `admission_year`, `phone`) VALUES
(1, 18, 'GC/1001/18', 1, 'Regular', 4, 2021, '+251922000001'),
(2, 19, 'GC/1002/18', 2, 'Regular', 3, 2022, '+251922000002'),
(3, 20, 'GC/1003/18', 1, 'Extension', 4, 2021, '+251922000003');

-- 8. System Settings
INSERT INTO `system_settings` (`setting_key`, `setting_value`, `description`) VALUES
('institution_name', 'Global College', 'Name of the academic institution'),
('campus_name', 'Ambo Campus', 'Branch/Campus identifier'),
('current_academic_year', '2026/2027', 'Active academic academic year'),
('current_semester', 'Semester II', 'Active academic semester'),
('contact_email', 'clearance@globalcollege.edu.et', 'Office contact email'),
('contact_phone', '+251 11 236 0000', 'Office contact telephone'),
('enable_qr_verification', '1', 'Flag to enable public QR certificate checking'),
('system_version', '1.0.0', 'Current software release version');
