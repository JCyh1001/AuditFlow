USE auditflow_db;

-- 1. STAFF TABLE
CREATE TABLE staff (
    staff_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    position VARCHAR(50),
    weekly_capacity DECIMAL(6,2) DEFAULT 40,
    status ENUM('Active', 'Inactive') DEFAULT 'Active'
);

-- 2. USERS TABLE
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    staff_id INT UNIQUE,
    username VARCHAR(50) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('Partner', 'Manager', 'Staff') NOT NULL,
    FOREIGN KEY (staff_id) REFERENCES staff(staff_id)
);

-- 3. CLIENTS TABLE
CREATE TABLE clients (
    client_id INT AUTO_INCREMENT PRIMARY KEY,
    company_name VARCHAR(150) NOT NULL,
    registration_no VARCHAR(50) UNIQUE,
    email VARCHAR(100),
    phone VARCHAR(30),
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 4. LEADS TABLE
CREATE TABLE leads (
    lead_id INT AUTO_INCREMENT PRIMARY KEY,
    company_name VARCHAR(150) NOT NULL,
    contact_person VARCHAR(100),
    email VARCHAR(100),
    phone VARCHAR(30),
    status ENUM('New', 'Contacted', 'Interested', 'Converted', 'Rejected')
    DEFAULT 'New',
    converted_client_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (converted_client_id)
        REFERENCES clients(client_id)
);

-- 5. ENGAGEMENTS TABLE
CREATE TABLE engagements (
    engagement_id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    engagement_name VARCHAR(150) NOT NULL,
    engagement_type ENUM('Audit', 'Tax') NOT NULL,
    manager_id INT,
    start_date DATE,
    end_date DATE,
    budgeted_hours DECIMAL(8,2) DEFAULT 0,
    status ENUM('Planning', 'In Progress', 'Completed', 'On Hold')
    DEFAULT 'Planning',
    FOREIGN KEY (client_id) REFERENCES clients(client_id),
    FOREIGN KEY (manager_id) REFERENCES staff(staff_id)
);

-- 6. ENGAGEMENT STAFF TABLE
CREATE TABLE engagement_staff (
    id INT AUTO_INCREMENT PRIMARY KEY,
    engagement_id INT NOT NULL,
    staff_id INT NOT NULL,
    assigned_role VARCHAR(50),
    assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (engagement_id, staff_id),
    FOREIGN KEY (engagement_id) REFERENCES engagements(engagement_id),
    FOREIGN KEY (staff_id) REFERENCES staff(staff_id)
);

-- 7. ALLOCATIONS TABLE
CREATE TABLE allocations (
    allocation_id INT AUTO_INCREMENT PRIMARY KEY,
    engagement_id INT NOT NULL,
    staff_id INT NOT NULL,
    week_start DATE NOT NULL,
    allocated_hours DECIMAL(6,2) NOT NULL,
    FOREIGN KEY (engagement_id) REFERENCES engagements(engagement_id),
    FOREIGN KEY (staff_id) REFERENCES staff(staff_id)
);

-- 8. TIMESHEETS TABLE
CREATE TABLE timesheets (
    timesheet_id INT AUTO_INCREMENT PRIMARY KEY,
    engagement_id INT NOT NULL,
    staff_id INT NOT NULL,
    work_date DATE NOT NULL,
    hours DECIMAL(5,2) NOT NULL,
    description TEXT,
    status ENUM('Draft', 'Submitted', 'Approved', 'Rejected')
    DEFAULT 'Draft',
    approved_by INT NULL,
    submitted_at DATETIME NULL,
    approved_at DATETIME NULL,
    FOREIGN KEY (engagement_id) REFERENCES engagements(engagement_id),
    FOREIGN KEY (staff_id) REFERENCES staff(staff_id),
    FOREIGN KEY (approved_by) REFERENCES staff(staff_id)
);

-- 9. TAX DEADLINES TABLE
CREATE TABLE tax_deadlines (
    deadline_id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    engagement_id INT NULL,
    deadline_name VARCHAR(150) NOT NULL,
    due_date DATE NOT NULL,
    responsible_staff_id INT NULL,
    status ENUM('Upcoming', 'Completed', 'Overdue')
    DEFAULT 'Upcoming',
    completion_evidence TEXT,
    FOREIGN KEY (client_id) REFERENCES clients(client_id),
    FOREIGN KEY (engagement_id) REFERENCES engagements(engagement_id),
    FOREIGN KEY (responsible_staff_id) REFERENCES staff(staff_id)
);
-- STAFF DATA
INSERT INTO staff
(full_name, email, position, weekly_capacity, status)
VALUES
('Daniel Tan', 'daniel@auditflow.com', 'Partner', 40, 'Active'),
('Sarah Lim', 'sarah@auditflow.com', 'Manager', 40, 'Active'),
('Jason Lee', 'jason@auditflow.com', 'Senior Auditor', 40, 'Active'),
('Emily Wong', 'emily@auditflow.com', 'Tax Assistant', 40, 'Active');

-- ==========================================
-- CLIENT DEMO DATA
-- ==========================================

INSERT INTO clients
(company_name, registration_no, email, phone, address)
VALUES
(
    'Meranti Components Sdn. Bhd.',
    '202601001001',
    'admin@meranti.test',
    '0123456789',
    'Johor Bahru, Johor'
);

-- ==========================================
-- LEAD DEMO DATA
-- ==========================================

INSERT INTO leads
(company_name, contact_person, email, phone, status)
VALUES
(
    'ABC Manufacturing Sdn. Bhd.',
    'Alex Tan',
    'alex@abc.test',
    '0123456788',
    'New'
);
-- ==========================================
-- ENGAGEMENT DEMO DATA
-- ==========================================

INSERT INTO engagements
(client_id, engagement_name, engagement_type, manager_id,
 start_date, end_date, budgeted_hours, status)

SELECT
    c.client_id,
    'Meranti Annual Audit 2026',
    'Audit',
    s.staff_id,
    '2026-12-14',
    '2027-03-31',
    120,
    'In Progress'
FROM clients c
CROSS JOIN staff s
WHERE c.company_name = 'Meranti Components Sdn. Bhd.'
AND c.registration_no = '202601001001'
AND s.full_name = 'Sarah Lim';

INSERT INTO engagements
(client_id, engagement_name, engagement_type, manager_id,
 start_date, end_date, budgeted_hours, status)

SELECT
    c.client_id,
    'Meranti Tax Compliance 2026',
    'Tax',
    s.staff_id,
    '2026-12-14',
    '2027-03-31',
    80,
    'Planning'
FROM clients c
CROSS JOIN staff s
WHERE c.company_name = 'Meranti Components Sdn. Bhd.'
AND c.registration_no = '202601001001'
AND s.full_name = 'Sarah Lim';

-- ==========================================
-- ALLOCATION DEMO DATA
-- ==========================================

-- Jason Lee: 32 hours for Annual Audit
INSERT INTO allocations
(engagement_id, staff_id, week_start, allocated_hours)

SELECT
    e.engagement_id,
    s.staff_id,
    '2026-12-14',
    32

FROM engagements e
CROSS JOIN staff s

WHERE e.engagement_name = 'Meranti Annual Audit 2026'
AND s.full_name = 'Jason Lee';


-- Jason Lee: 16 hours for Tax Compliance
INSERT INTO allocations
(engagement_id, staff_id, week_start, allocated_hours)

SELECT
    e.engagement_id,
    s.staff_id,
    '2026-12-14',
    16

FROM engagements e
CROSS JOIN staff s

WHERE e.engagement_name = 'Meranti Tax Compliance 2026'
AND s.full_name = 'Jason Lee';

-- ==========================================
-- TAX DEADLINE DEMO DATA
-- ==========================================

-- Upcoming Tax Deadline
INSERT INTO tax_deadlines
(client_id, engagement_id, deadline_name, due_date,
 responsible_staff_id, status)

SELECT
    c.client_id,
    e.engagement_id,
    'Annual Tax Filing',
    '2027-01-15',
    s.staff_id,
    'Upcoming'

FROM clients c
JOIN engagements e ON e.client_id = c.client_id
CROSS JOIN staff s

WHERE c.registration_no = '202601001001'
AND e.engagement_name = 'Meranti Tax Compliance 2026'
AND s.full_name = 'Emily Wong';


-- Overdue Tax Deadline
INSERT INTO tax_deadlines
(client_id, engagement_id, deadline_name, due_date,
 responsible_staff_id, status)

SELECT
    c.client_id,
    e.engagement_id,
    'Previous Tax Submission',
    '2026-12-01',
    s.staff_id,
    'Overdue'

FROM clients c
JOIN engagements e ON e.client_id = c.client_id
CROSS JOIN staff s

WHERE c.registration_no = '202601001001'
AND e.engagement_name = 'Meranti Tax Compliance 2026'
AND s.full_name = 'Emily Wong';

-- ==========================================
-- TIMESHEET DEMO DATA
-- ==========================================

-- Jason Lee: Submitted Timesheet
INSERT INTO timesheets
(engagement_id, staff_id, work_date, hours,
 description, status, submitted_at)

SELECT
    e.engagement_id,
    s.staff_id,
    '2026-12-14',
    6,
    'Audit documentation and financial statement review',
    'Submitted',
    NOW()

FROM engagements e
CROSS JOIN staff s

WHERE e.engagement_name = 'Meranti Annual Audit 2026'
AND s.full_name = 'Jason Lee';


-- Emily Wong: Draft Timesheet
INSERT INTO timesheets
(engagement_id, staff_id, work_date, hours,
 description, status)

SELECT
    e.engagement_id,
    s.staff_id,
    '2026-12-14',
    4,
    'Tax document preparation',
    'Draft'

FROM engagements e
CROSS JOIN staff s

WHERE e.engagement_name = 'Meranti Tax Compliance 2026'
AND s.full_name = 'Emily Wong';

-- ==========================================
-- ENGAGEMENT STAFF DEMO DATA
-- ==========================================

-- Annual Audit Team
INSERT INTO engagement_staff
(engagement_id, staff_id, assigned_role)

SELECT
    e.engagement_id,
    s.staff_id,
    CASE
        WHEN s.full_name = 'Sarah Lim' THEN 'Manager'
        WHEN s.full_name = 'Jason Lee' THEN 'Senior Auditor'
    END

FROM engagements e
CROSS JOIN staff s

WHERE e.engagement_name = 'Meranti Annual Audit 2026'
AND s.full_name IN ('Sarah Lim', 'Jason Lee');


-- Tax Compliance Team
INSERT INTO engagement_staff
(engagement_id, staff_id, assigned_role)

SELECT
    e.engagement_id,
    s.staff_id,
    CASE
        WHEN s.full_name = 'Sarah Lim' THEN 'Manager'
        WHEN s.full_name = 'Emily Wong' THEN 'Tax Assistant'
    END

FROM engagements e
CROSS JOIN staff s

WHERE e.engagement_name = 'Meranti Tax Compliance 2026'
AND s.full_name IN ('Sarah Lim', 'Emily Wong');

