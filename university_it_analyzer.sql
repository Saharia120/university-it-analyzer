-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Dec 04, 2026 at 06:09 AM
-- Server version: 10.11.19-MariaDB
-- PHP Version: 8.3.37

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `university_it_analyzer`
--

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `department_id` int(11) NOT NULL,
  `department_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`department_id`, `department_name`, `description`, `created_at`) VALUES
(1, 'Computer Science & Engineering', '', '2026-12-01 10:29:50'),
(2, 'Department of Computer Science and Engineering.', '', '2026-12-01 10:30:05'),
(3, 'Administration', 'University administrative office.', '2026-12-01 10:31:14');

-- --------------------------------------------------------

--
-- Table structure for table `incidents`
--

CREATE TABLE `incidents` (
  `incident_id` int(11) NOT NULL,
  `reporter_id` int(11) NOT NULL,
  `assigned_to` int(11) DEFAULT NULL,
  `category_id` int(11) NOT NULL,
  `priority_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text NOT NULL,
  `location` varchar(150) DEFAULT NULL,
  `status` enum('Open','Assigned','In Progress','On Hold','Resolved','Closed') DEFAULT 'Open',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `resolved_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `incidents`
--

INSERT INTO `incidents` (`incident_id`, `reporter_id`, `assigned_to`, `category_id`, `priority_id`, `title`, `description`, `location`, `status`, `created_at`, `updated_at`, `resolved_at`) VALUES
(1, 1, 2, 1, 3, 'Computer Not Working', 'The computer in the university lab is not turning on.', 'Computer Lab 01', 'Resolved', '2026-12-01 10:42:42', '2026-12-02 12:30:49', '2026-12-02 18:30:49'),
(2, 3, NULL, 1, 2, 'Student Lab Computer Not Working', 'A computer in the student lab is not turning on. I checked the power cable, but the computer is still not responding. Please check and resolve the issue.', 'Computer Lab 02', 'Open', '2026-12-03 05:52:55', '2026-12-03 05:52:55', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `incident_categories`
--

CREATE TABLE `incident_categories` (
  `category_id` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `incident_categories`
--

INSERT INTO `incident_categories` (`category_id`, `category_name`, `description`) VALUES
(1, 'Hardware', 'Computer and hardware-related problems'),
(2, 'Software', 'Software installation and application issues'),
(3, 'Network', 'Internet and network connectivity problems'),
(4, 'Security', 'Security-related incidents'),
(5, 'Email', 'Email and communication problems'),
(6, 'Other', 'Other IT-related incidents');

-- --------------------------------------------------------

--
-- Table structure for table `incident_logs`
--

CREATE TABLE `incident_logs` (
  `log_id` int(11) NOT NULL,
  `incident_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `work_note` text NOT NULL,
  `time_spent_minutes` int(11) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `incident_logs`
--

INSERT INTO `incident_logs` (`log_id`, `incident_id`, `user_id`, `work_note`, `time_spent_minutes`, `created_at`) VALUES
(1, 1, 1, 'Checked the computer hardware and identified a possible power supply issue.', 30, '2026-12-01 10:53:41'),
(2, 1, 1, 'Performed detailed hardware troubleshooting, checked the power supply connections, tested the computer components and confirmed that the system is working properly.', 45, '2026-12-02 06:13:19'),
(3, 1, 2, 'Checked the computer hardware and performed', 39, '2026-12-02 12:33:15');

-- --------------------------------------------------------

--
-- Table structure for table `incident_status_history`
--

CREATE TABLE `incident_status_history` (
  `history_id` int(11) NOT NULL,
  `incident_id` int(11) NOT NULL,
  `changed_by` int(11) NOT NULL,
  `old_status` varchar(30) DEFAULT NULL,
  `new_status` varchar(30) NOT NULL,
  `remarks` text DEFAULT NULL,
  `changed_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `incident_status_history`
--

INSERT INTO `incident_status_history` (`history_id`, `incident_id`, `changed_by`, `old_status`, `new_status`, `remarks`, `changed_at`) VALUES
(1, 1, 1, 'Open', 'Assigned', 'Technician assigned by administrator.', '2026-12-01 10:45:21'),
(2, 1, 1, 'Assigned', 'In Progress', 'Technician started checking the computer hardware in Computer Lab 01.', '2026-12-01 10:49:47'),
(3, 1, 1, 'In Progress', 'On Hold', 'Incident investigation is temporarily on hold due to the need for additional hardware components.', '2026-12-02 06:02:00'),
(4, 1, 1, 'On Hold', 'In Progress', 'The required hardware components are now available. Technician has resumed troubleshooting the computer.', '2026-12-02 06:02:58'),
(5, 1, 2, 'In Progress', 'Resolved', 'Technician testing status update.', '2026-12-02 12:30:49');

-- --------------------------------------------------------

--
-- Table structure for table `priorities`
--

CREATE TABLE `priorities` (
  `priority_id` int(11) NOT NULL,
  `priority_name` varchar(30) NOT NULL,
  `priority_level` int(11) NOT NULL,
  `description` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `priorities`
--

INSERT INTO `priorities` (`priority_id`, `priority_name`, `priority_level`, `description`) VALUES
(1, 'Low', 1, 'Minor issue with low impact'),
(2, 'Medium', 2, 'Moderate issue affecting normal work'),
(3, 'High', 3, 'Major issue affecting important work'),
(4, 'Critical', 4, 'Urgent issue affecting critical services');

-- --------------------------------------------------------

--
-- Table structure for table `service_requests`
--

CREATE TABLE `service_requests` (
  `request_id` int(11) NOT NULL,
  `requester_id` int(11) NOT NULL,
  `assigned_to` int(11) DEFAULT NULL,
  `priority_id` int(11) NOT NULL,
  `request_type` varchar(100) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text NOT NULL,
  `location` varchar(150) DEFAULT NULL,
  `status` enum('Open','Assigned','In Progress','On Hold','Resolved','Closed') DEFAULT 'Open',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `resolved_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `service_requests`
--

INSERT INTO `service_requests` (`request_id`, `requester_id`, `assigned_to`, `priority_id`, `request_type`, `title`, `description`, `location`, `status`, `created_at`, `updated_at`, `resolved_at`) VALUES
(1, 1, 2, 2, 'Software Installation', 'Install Microsoft Office', 'Microsoft Office is required for academic and administrative work.', 'Computer Lab 02', 'Resolved', '2026-12-01 10:58:16', '2026-12-02 12:57:24', '2026-12-02 18:57:24'),
(2, 3, NULL, 2, 'Software Installation', 'Install PDF Reader Software', 'I need a PDF reader software installed on my computer for academic purposes. Please install a suitable PDF reader.', 'Computer Lab 02', 'Open', '2026-12-03 05:55:23', '2026-12-03 05:55:23', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `service_request_logs`
--

CREATE TABLE `service_request_logs` (
  `log_id` int(11) NOT NULL,
  `request_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `work_note` text NOT NULL,
  `time_spent_minutes` int(11) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `service_request_logs`
--

INSERT INTO `service_request_logs` (`log_id`, `request_id`, `user_id`, `work_note`, `time_spent_minutes`, `created_at`) VALUES
(1, 1, 1, 'Installed Microsoft Office and verified that the applications open correctly.', 25, '2026-12-01 12:34:51'),
(2, 1, 1, 'Installed Microsoft Office on the university computer, configured the required applications and verified that Word, Excel and PowerPoint are working correctly.', 39, '2026-12-02 06:15:39'),
(3, 1, 2, 'Reviewed the software installation request and checked the required installation files.', 30, '2026-12-02 12:49:30');

-- --------------------------------------------------------

--
-- Table structure for table `service_status_history`
--

CREATE TABLE `service_status_history` (
  `history_id` int(11) NOT NULL,
  `request_id` int(11) NOT NULL,
  `changed_by` int(11) NOT NULL,
  `old_status` varchar(30) DEFAULT NULL,
  `new_status` varchar(30) NOT NULL,
  `remarks` text DEFAULT NULL,
  `changed_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `service_status_history`
--

INSERT INTO `service_status_history` (`history_id`, `request_id`, `changed_by`, `old_status`, `new_status`, `remarks`, `changed_at`) VALUES
(1, 1, 1, 'Open', 'Assigned', 'Technician assigned by administrator.', '2026-12-01 11:01:31'),
(2, 1, 1, 'Assigned', 'In Progress', 'Technician started installing Microsoft Office on the university computer.', '2026-12-01 11:03:35'),
(3, 1, 1, 'In Progress', 'On Hold', 'Microsoft Office installation is temporarily on hold due to a software compatibility issue.', '2026-12-02 06:07:51'),
(4, 1, 1, 'On Hold', 'In Progress', 'The software compatibility issue has been resolved. Technician has resumed the Microsoft Office installation process.', '2026-12-02 06:09:47'),
(5, 1, 2, 'In Progress', 'Resolved', 'Service request completed successfully. Microsoft Office installation has been verified.', '2026-12-02 12:57:24');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','technician','staff_student') NOT NULL,
  `department_id` int(11) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `full_name`, `email`, `password_hash`, `role`, `department_id`, `phone`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'System Administrator', 'admin@example.com', '$2y$10$fcZZsCEx9TRlM2nsagmb4uKpfhWdZmeTAnVQo0IgPCGDcZJ882t1m', 'admin', NULL, NULL, 1, '2026-11-30 11:54:54', '2026-11-30 11:54:54'),
(2, 'Rahim Ahmed', 'rahim.tech@example.com', '$2y$10$aTYA69sfCziqgD1Imqz41eDgfzGh64AkXVczppepEaWnZm5Vl.RrC', 'technician', 1, '01712345678', 1, '2026-12-01 10:36:05', '2026-12-01 10:36:05'),
(3, 'Test Student', 'student@example.com', '$2y$10$TD3aSs316wczO48eVe.jUeuo2N.MIh3J/J8HrCWZ8.Gf9RkgWg3ba', 'staff_student', 1, '0123456789', 1, '2026-12-02 05:06:43', '2026-12-02 05:06:43');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`department_id`),
  ADD UNIQUE KEY `department_name` (`department_name`);

--
-- Indexes for table `incidents`
--
ALTER TABLE `incidents`
  ADD PRIMARY KEY (`incident_id`),
  ADD KEY `reporter_id` (`reporter_id`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `priority_id` (`priority_id`),
  ADD KEY `idx_incident_status` (`status`),
  ADD KEY `idx_incident_created` (`created_at`),
  ADD KEY `idx_incident_assigned` (`assigned_to`);

--
-- Indexes for table `incident_categories`
--
ALTER TABLE `incident_categories`
  ADD PRIMARY KEY (`category_id`),
  ADD UNIQUE KEY `category_name` (`category_name`);

--
-- Indexes for table `incident_logs`
--
ALTER TABLE `incident_logs`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `incident_id` (`incident_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `incident_status_history`
--
ALTER TABLE `incident_status_history`
  ADD PRIMARY KEY (`history_id`),
  ADD KEY `incident_id` (`incident_id`),
  ADD KEY `changed_by` (`changed_by`);

--
-- Indexes for table `priorities`
--
ALTER TABLE `priorities`
  ADD PRIMARY KEY (`priority_id`),
  ADD UNIQUE KEY `priority_name` (`priority_name`),
  ADD UNIQUE KEY `priority_level` (`priority_level`);

--
-- Indexes for table `service_requests`
--
ALTER TABLE `service_requests`
  ADD PRIMARY KEY (`request_id`),
  ADD KEY `requester_id` (`requester_id`),
  ADD KEY `priority_id` (`priority_id`),
  ADD KEY `idx_request_status` (`status`),
  ADD KEY `idx_request_created` (`created_at`),
  ADD KEY `idx_request_assigned` (`assigned_to`);

--
-- Indexes for table `service_request_logs`
--
ALTER TABLE `service_request_logs`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `request_id` (`request_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `service_status_history`
--
ALTER TABLE `service_status_history`
  ADD PRIMARY KEY (`history_id`),
  ADD KEY `request_id` (`request_id`),
  ADD KEY `changed_by` (`changed_by`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `department_id` (`department_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `department_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `incidents`
--
ALTER TABLE `incidents`
  MODIFY `incident_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `incident_categories`
--
ALTER TABLE `incident_categories`
  MODIFY `category_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `incident_logs`
--
ALTER TABLE `incident_logs`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `incident_status_history`
--
ALTER TABLE `incident_status_history`
  MODIFY `history_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `priorities`
--
ALTER TABLE `priorities`
  MODIFY `priority_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `service_requests`
--
ALTER TABLE `service_requests`
  MODIFY `request_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `service_request_logs`
--
ALTER TABLE `service_request_logs`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `service_status_history`
--
ALTER TABLE `service_status_history`
  MODIFY `history_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `incidents`
--
ALTER TABLE `incidents`
  ADD CONSTRAINT `incidents_ibfk_1` FOREIGN KEY (`reporter_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `incidents_ibfk_2` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `incidents_ibfk_3` FOREIGN KEY (`category_id`) REFERENCES `incident_categories` (`category_id`),
  ADD CONSTRAINT `incidents_ibfk_4` FOREIGN KEY (`priority_id`) REFERENCES `priorities` (`priority_id`);

--
-- Constraints for table `incident_logs`
--
ALTER TABLE `incident_logs`
  ADD CONSTRAINT `incident_logs_ibfk_1` FOREIGN KEY (`incident_id`) REFERENCES `incidents` (`incident_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `incident_logs_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `incident_status_history`
--
ALTER TABLE `incident_status_history`
  ADD CONSTRAINT `incident_status_history_ibfk_1` FOREIGN KEY (`incident_id`) REFERENCES `incidents` (`incident_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `incident_status_history_ibfk_2` FOREIGN KEY (`changed_by`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `service_requests`
--
ALTER TABLE `service_requests`
  ADD CONSTRAINT `service_requests_ibfk_1` FOREIGN KEY (`requester_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `service_requests_ibfk_2` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `service_requests_ibfk_3` FOREIGN KEY (`priority_id`) REFERENCES `priorities` (`priority_id`);

--
-- Constraints for table `service_request_logs`
--
ALTER TABLE `service_request_logs`
  ADD CONSTRAINT `service_request_logs_ibfk_1` FOREIGN KEY (`request_id`) REFERENCES `service_requests` (`request_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `service_request_logs_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `service_status_history`
--
ALTER TABLE `service_status_history`
  ADD CONSTRAINT `service_status_history_ibfk_1` FOREIGN KEY (`request_id`) REFERENCES `service_requests` (`request_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `service_status_history_ibfk_2` FOREIGN KEY (`changed_by`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
