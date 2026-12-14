-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 14, 2026 at 05:59 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `auditflow_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `allocations`
--

CREATE TABLE `allocations` (
  `allocation_id` int(11) NOT NULL,
  `engagement_id` int(11) NOT NULL,
  `staff_id` int(11) NOT NULL,
  `week_start` date NOT NULL,
  `allocated_hours` decimal(6,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `allocations`
--

INSERT INTO `allocations` (`allocation_id`, `engagement_id`, `staff_id`, `week_start`, `allocated_hours`) VALUES
(1, 1, 3, '2026-12-14', 32.00),
(2, 2, 3, '2026-12-14', 16.00);

-- --------------------------------------------------------

--
-- Table structure for table `clients`
--

CREATE TABLE `clients` (
  `client_id` int(11) NOT NULL,
  `company_name` varchar(150) NOT NULL,
  `registration_no` varchar(50) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `clients`
--

INSERT INTO `clients` (`client_id`, `company_name`, `registration_no`, `email`, `phone`, `address`, `created_at`) VALUES
(1, 'Meranti Components Sdn. Bhd.', '202601000001', 'admin@meranti.test', '0123456789', 'Johor, Malaysia', '2026-12-13 16:24:40'),
(2, 'Success Consultancy Sdn. Bhd', NULL, 'jimmy67@gmail.com', '012-46853927', NULL, '2026-12-13 16:43:17'),
(3, 'Meranti Components Sdn. Bhd', NULL, 'david@gmail.com', '01112345678', NULL, '2026-12-13 16:46:58'),
(4, 'Sunrise Technology Sdn. Bhd', '202612141234', 'david@sunrise.test', '0123456789', NULL, '2026-12-13 16:53:33'),
(5, 'Sunrise Trading Sdn. Bhd.', '202614125678', 'alex@gmail.com', '012-3456789', NULL, '2026-12-13 17:31:00');

-- --------------------------------------------------------

--
-- Table structure for table `engagements`
--

CREATE TABLE `engagements` (
  `engagement_id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `engagement_name` varchar(150) NOT NULL,
  `engagement_type` enum('Audit','Tax') NOT NULL,
  `manager_id` int(11) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `budgeted_hours` decimal(8,2) DEFAULT 0.00,
  `status` enum('Planning','In Progress','Completed','On Hold') DEFAULT 'Planning'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `engagements`
--

INSERT INTO `engagements` (`engagement_id`, `client_id`, `engagement_name`, `engagement_type`, `manager_id`, `start_date`, `end_date`, `budgeted_hours`, `status`) VALUES
(1, 1, 'Meranti Annual Audit 2026', 'Audit', 2, '2026-12-14', '2027-03-31', 120.00, 'In Progress'),
(2, 1, 'Meranti Tax Compliance 2026', 'Tax', 2, '2026-12-14', '2027-03-31', 80.00, 'Planning');

-- --------------------------------------------------------

--
-- Table structure for table `engagement_staff`
--

CREATE TABLE `engagement_staff` (
  `id` int(11) NOT NULL,
  `engagement_id` int(11) NOT NULL,
  `staff_id` int(11) NOT NULL,
  `assigned_role` varchar(50) DEFAULT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `leads`
--

CREATE TABLE `leads` (
  `lead_id` int(11) NOT NULL,
  `company_name` varchar(150) NOT NULL,
  `contact_person` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `status` enum('New','Contacted','Interested','Converted','Rejected') DEFAULT 'New',
  `converted_client_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `leads`
--

INSERT INTO `leads` (`lead_id`, `company_name`, `contact_person`, `email`, `phone`, `status`, `converted_client_id`, `created_at`) VALUES
(1, 'ABC Manufacturing Sdn. Bhd.', 'Michael Tan', 'michael@abc.test', '01112345678', 'Interested', NULL, '2026-12-13 16:24:57'),
(2, 'Success Consultancy Sdn. Bhd', 'Jimmy', 'jimmy67@gmail.com', '012-46853927', 'Converted', 2, '2026-12-13 16:29:38'),
(3, 'Sunrise Technology Sdn. Bhd', 'David Lim', 'david@sunrise.test', '0123456789', 'Converted', 4, '2026-12-13 16:32:53'),
(4, 'Meranti Components Sdn. Bhd', 'David Lim', 'david@gmail.com', '01112345678', 'Converted', 3, '2026-12-13 16:46:34'),
(5, 'Sunrise Trading Sdn. Bhd.', 'Alex Tan', 'alex@gmail.com', '012-3456789', 'Converted', 5, '2026-12-13 17:30:04'),
(6, 'GreenTech Solutions Sdn. Bhd', 'Jason Lee', 'jason@gmail.com', '016-8956423', 'New', NULL, '2026-12-13 17:32:36');

-- --------------------------------------------------------

--
-- Table structure for table `staff`
--

CREATE TABLE `staff` (
  `staff_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `position` varchar(50) DEFAULT NULL,
  `weekly_capacity` decimal(6,2) DEFAULT 40.00,
  `status` enum('Active','Inactive') DEFAULT 'Active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `staff`
--

INSERT INTO `staff` (`staff_id`, `full_name`, `email`, `position`, `weekly_capacity`, `status`) VALUES
(1, 'Daniel Tan', 'daniel@auditflow.test', 'Partner', 40.00, 'Active'),
(2, 'Sarah Lim', 'sarah@auditflow.test', 'Manager', 40.00, 'Active'),
(3, 'Jason Lee', 'jason@auditflow.test', 'Senior Auditor', 40.00, 'Active'),
(4, 'Emily Wong', 'emily@auditflow.test', 'Tax Assistant', 40.00, 'Active');

-- --------------------------------------------------------

--
-- Table structure for table `tax_deadlines`
--

CREATE TABLE `tax_deadlines` (
  `deadline_id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `engagement_id` int(11) DEFAULT NULL,
  `deadline_name` varchar(150) NOT NULL,
  `due_date` date NOT NULL,
  `responsible_staff_id` int(11) DEFAULT NULL,
  `status` enum('Upcoming','Completed','Overdue') DEFAULT 'Upcoming',
  `completion_evidence` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tax_deadlines`
--

INSERT INTO `tax_deadlines` (`deadline_id`, `client_id`, `engagement_id`, `deadline_name`, `due_date`, `responsible_staff_id`, `status`, `completion_evidence`) VALUES
(1, 1, 2, 'Annual Tax Filing', '2027-01-15', 4, 'Upcoming', NULL),
(2, 1, 2, 'Previous Tax Submission', '2026-12-01', 4, 'Overdue', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `timesheets`
--

CREATE TABLE `timesheets` (
  `timesheet_id` int(11) NOT NULL,
  `engagement_id` int(11) NOT NULL,
  `staff_id` int(11) NOT NULL,
  `work_date` date NOT NULL,
  `hours` decimal(5,2) NOT NULL,
  `description` text DEFAULT NULL,
  `status` enum('Draft','Submitted','Approved','Rejected') DEFAULT 'Draft',
  `approved_by` int(11) DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `staff_id` int(11) DEFAULT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('Partner','Manager','Staff') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `staff_id`, `username`, `password_hash`, `role`) VALUES
(1, 1, 'partner', '$2y$10$XrhOMtFW/9ER7b9BfkBPj.RMjiLN7XYx06m57Z7Aq3giDOzwLkBd.', 'Partner'),
(2, 2, 'manager', '$2y$10$WA231sgMJdq9w5Vu0WUz8.Zn2OfVtCI4Mvvbz9NYLUp/0cfi6tqZ2', 'Manager'),
(3, 3, 'jason', '$2y$10$W2SctLP7YJqw6i4njZkvhuPWNEhmOsCEB.j3DT/EwqEXESE/G1gda', 'Staff'),
(4, 4, 'emily', '$2y$10$X2UQWEMYISN/ii9.yEDrXeMJvUNTv6iWdC06vaM/7B6CcudgUxj8u', 'Staff');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `allocations`
--
ALTER TABLE `allocations`
  ADD PRIMARY KEY (`allocation_id`),
  ADD KEY `engagement_id` (`engagement_id`),
  ADD KEY `staff_id` (`staff_id`);

--
-- Indexes for table `clients`
--
ALTER TABLE `clients`
  ADD PRIMARY KEY (`client_id`),
  ADD UNIQUE KEY `registration_no` (`registration_no`);

--
-- Indexes for table `engagements`
--
ALTER TABLE `engagements`
  ADD PRIMARY KEY (`engagement_id`),
  ADD KEY `client_id` (`client_id`),
  ADD KEY `manager_id` (`manager_id`);

--
-- Indexes for table `engagement_staff`
--
ALTER TABLE `engagement_staff`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `engagement_id` (`engagement_id`,`staff_id`),
  ADD KEY `staff_id` (`staff_id`);

--
-- Indexes for table `leads`
--
ALTER TABLE `leads`
  ADD PRIMARY KEY (`lead_id`),
  ADD KEY `converted_client_id` (`converted_client_id`);

--
-- Indexes for table `staff`
--
ALTER TABLE `staff`
  ADD PRIMARY KEY (`staff_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `tax_deadlines`
--
ALTER TABLE `tax_deadlines`
  ADD PRIMARY KEY (`deadline_id`),
  ADD KEY `client_id` (`client_id`),
  ADD KEY `engagement_id` (`engagement_id`),
  ADD KEY `responsible_staff_id` (`responsible_staff_id`);

--
-- Indexes for table `timesheets`
--
ALTER TABLE `timesheets`
  ADD PRIMARY KEY (`timesheet_id`),
  ADD KEY `engagement_id` (`engagement_id`),
  ADD KEY `staff_id` (`staff_id`),
  ADD KEY `approved_by` (`approved_by`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `staff_id` (`staff_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `allocations`
--
ALTER TABLE `allocations`
  MODIFY `allocation_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `clients`
--
ALTER TABLE `clients`
  MODIFY `client_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `engagements`
--
ALTER TABLE `engagements`
  MODIFY `engagement_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `engagement_staff`
--
ALTER TABLE `engagement_staff`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `leads`
--
ALTER TABLE `leads`
  MODIFY `lead_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `staff`
--
ALTER TABLE `staff`
  MODIFY `staff_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `tax_deadlines`
--
ALTER TABLE `tax_deadlines`
  MODIFY `deadline_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `timesheets`
--
ALTER TABLE `timesheets`
  MODIFY `timesheet_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `allocations`
--
ALTER TABLE `allocations`
  ADD CONSTRAINT `allocations_ibfk_1` FOREIGN KEY (`engagement_id`) REFERENCES `engagements` (`engagement_id`),
  ADD CONSTRAINT `allocations_ibfk_2` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`staff_id`);

--
-- Constraints for table `engagements`
--
ALTER TABLE `engagements`
  ADD CONSTRAINT `engagements_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`client_id`),
  ADD CONSTRAINT `engagements_ibfk_2` FOREIGN KEY (`manager_id`) REFERENCES `staff` (`staff_id`);

--
-- Constraints for table `engagement_staff`
--
ALTER TABLE `engagement_staff`
  ADD CONSTRAINT `engagement_staff_ibfk_1` FOREIGN KEY (`engagement_id`) REFERENCES `engagements` (`engagement_id`),
  ADD CONSTRAINT `engagement_staff_ibfk_2` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`staff_id`);

--
-- Constraints for table `leads`
--
ALTER TABLE `leads`
  ADD CONSTRAINT `leads_ibfk_1` FOREIGN KEY (`converted_client_id`) REFERENCES `clients` (`client_id`);

--
-- Constraints for table `tax_deadlines`
--
ALTER TABLE `tax_deadlines`
  ADD CONSTRAINT `tax_deadlines_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`client_id`),
  ADD CONSTRAINT `tax_deadlines_ibfk_2` FOREIGN KEY (`engagement_id`) REFERENCES `engagements` (`engagement_id`),
  ADD CONSTRAINT `tax_deadlines_ibfk_3` FOREIGN KEY (`responsible_staff_id`) REFERENCES `staff` (`staff_id`);

--
-- Constraints for table `timesheets`
--
ALTER TABLE `timesheets`
  ADD CONSTRAINT `timesheets_ibfk_1` FOREIGN KEY (`engagement_id`) REFERENCES `engagements` (`engagement_id`),
  ADD CONSTRAINT `timesheets_ibfk_2` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`staff_id`),
  ADD CONSTRAINT `timesheets_ibfk_3` FOREIGN KEY (`approved_by`) REFERENCES `staff` (`staff_id`);

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`staff_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
