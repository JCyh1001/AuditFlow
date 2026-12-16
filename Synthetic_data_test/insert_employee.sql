
USE auditflow_db;

INSERT IGNORE INTO staff
(full_name, email, position, weekly_capacity, status)
VALUES
('Daniel Tan', 'daniel@auditflow.test', 'Partner', 40, 'Active'),
('Sarah Lim', 'sarah@auditflow.test', 'Manager', 40, 'Active'),
('Jason Lee', 'jason@auditflow.test', 'Staff', 40, 'Active'),
('Emily Wong', 'emily@auditflow.test', 'Staff', 40, 'Active');



INSERT IGNORE INTO clients
(company_name, registration_no, email, phone, address)
VALUES
('ABC Technology Sdn. Bhd.', '202601001001',
 'abc@example.test', '0123456789',
 'Johor Bahru, Johor'),

('Sunrise Trading Sdn. Bhd.', '202601001002',
 'sunrise@example.test', '0134567890',
 'Skudai, Johor'),

('Global Solutions Sdn. Bhd.', '202601001003',
 'global@example.test', '0145678901',
 'Kulai, Johor');



INSERT INTO leads
(company_name, contact_person, email, phone, status)
SELECT
'Meranti Components Sdn. Bhd.',
'Michael Wong',
'michael@meranti.example.test',
'0167890123',
'New'
WHERE NOT EXISTS (
    SELECT 1 FROM leads
    WHERE company_name = 'Meranti Components Sdn. Bhd.'
);

INSERT INTO leads
(company_name, contact_person, email, phone, status)
SELECT
'Bright Future Sdn. Bhd.',
'Andrew Lim',
'andrew@brightfuture.example.test',
'0178901234',
'Contacted'
WHERE NOT EXISTS (
    SELECT 1 FROM leads
    WHERE company_name = 'Bright Future Sdn. Bhd.'
);



INSERT INTO engagements
(client_id, engagement_name, engagement_type,
 manager_id, start_date, end_date, budgeted_hours, status)

SELECT
c.client_id,
'Annual Audit 2026',
'Audit',
s.staff_id,
'2026-12-01',
'2027-03-31',
120,
'In Progress'
FROM clients c
JOIN staff s ON s.email = 'sarah@auditflow.test'
WHERE c.company_name = 'ABC Technology Sdn. Bhd.'
AND NOT EXISTS (
    SELECT 1 FROM engagements
    WHERE client_id = c.client_id
    AND engagement_name = 'Annual Audit 2026'
);

INSERT INTO engagements
(client_id, engagement_name, engagement_type,
 manager_id, start_date, end_date, budgeted_hours, status)

SELECT
c.client_id,
'Corporate Tax 2026',
'Tax',
s.staff_id,
'2026-12-01',
'2027-02-28',
80,
'Planning'
FROM clients c
JOIN staff s ON s.email = 'sarah@auditflow.test'
WHERE c.company_name = 'Sunrise Trading Sdn. Bhd.'
AND NOT EXISTS (
    SELECT 1 FROM engagements
    WHERE client_id = c.client_id
    AND engagement_name = 'Corporate Tax 2026'
);




INSERT IGNORE INTO engagement_staff
(engagement_id, staff_id, assigned_role)

SELECT
e.engagement_id,
s.staff_id,
'Staff'
FROM engagements e
JOIN clients c ON c.client_id = e.client_id
JOIN staff s ON s.email = 'jason@auditflow.test'
WHERE e.engagement_name = 'Annual Audit 2026'
AND c.company_name = 'ABC Technology Sdn. Bhd.';

INSERT IGNORE INTO engagement_staff
(engagement_id, staff_id, assigned_role)

SELECT
e.engagement_id,
s.staff_id,
'Staff'
FROM engagements e
JOIN clients c ON c.client_id = e.client_id
JOIN staff s ON s.email = 'emily@auditflow.test'
WHERE e.engagement_name = 'Corporate Tax 2026'
AND c.company_name = 'Sunrise Trading Sdn. Bhd.';
