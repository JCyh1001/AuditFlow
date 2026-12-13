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