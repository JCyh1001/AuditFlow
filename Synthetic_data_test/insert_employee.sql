
USE auditflow_db;

INSERT IGNORE INTO staff
(full_name, email, position, weekly_capacity, status)
VALUES
('Daniel Tan', 'daniel@auditflow.test', 'Partner', 40, 'Active'),
('Sarah Lim', 'sarah@auditflow.test', 'Manager', 40, 'Active'),
('Jason Lee', 'jason@auditflow.test', 'Staff', 40, 'Active'),
('Emily Wong', 'emily@auditflow.test', 'Staff', 40, 'Active');