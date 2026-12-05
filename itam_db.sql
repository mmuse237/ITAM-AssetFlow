-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Dec 05, 2026 at 01:33 AM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `itam_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `assets`
--

CREATE TABLE `assets` (
  `asset_id` int(11) NOT NULL,
  `asset_tag` varchar(50) NOT NULL,
  `asset_type` varchar(50) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'Available',
  `retired_date` date DEFAULT NULL,
  `retirement_reason` varchar(255) DEFAULT NULL,
  `retired_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `assets`
--

INSERT INTO `assets` (`asset_id`, `asset_tag`, `asset_type`, `status`, `retired_date`, `retirement_reason`, `retired_by`) VALUES
(1, 'IT-LAP-001', 'Laptop', 'Available', NULL, NULL, NULL),
(2, 'IT-LAP-002', 'Laptop', 'Retired', '2026-12-04', 'Equipment has reached the end of its useful lifecycle.', 3),
(3, 'IT-MON-001', 'Monitor', 'Assigned', NULL, NULL, NULL),
(4, 'IT-MON-002', 'Monitor', 'Available', NULL, NULL, NULL),
(5, 'IT-DESK-001', 'Desktop Computer', 'Available', NULL, NULL, NULL),
(6, 'IT-MOU-001', 'Mouse', 'Assigned', NULL, NULL, NULL),
(7, 'IT-KEY-001', 'Keyboard', 'Available', NULL, NULL, NULL),
(8, 'IT-LAP-003', 'Laptop', 'Retired', '2026-12-04', 'Equipment has reached the end of its useful lifecycle and is no longer suitable for organizational use.', 3),
(9, 'IT-LAP-005', 'Laptop', 'Available', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `asset_assignments`
--

CREATE TABLE `asset_assignments` (
  `assignment_id` int(11) NOT NULL,
  `asset_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `request_id` int(11) DEFAULT NULL,
  `assigned_date` date NOT NULL,
  `returned_date` date DEFAULT NULL,
  `assignment_status` varchar(20) NOT NULL DEFAULT 'Active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `asset_assignments`
--

INSERT INTO `asset_assignments` (`assignment_id`, `asset_id`, `user_id`, `request_id`, `assigned_date`, `returned_date`, `assignment_status`) VALUES
(1, 6, 1, 5, '2026-11-12', '2026-11-12', 'Returned'),
(2, 3, 1, 4, '2026-11-12', NULL, 'Active'),
(3, 6, 1, 6, '2026-11-12', NULL, 'Active'),
(4, 1, 1, 7, '2026-11-12', '2026-11-12', 'Returned'),
(5, 4, 1, 8, '2026-11-12', '2026-11-12', 'Returned'),
(6, 1, 1, 9, '2026-11-12', '2026-11-12', 'Returned'),
(7, 4, 1, 10, '2026-12-04', '2026-12-04', 'Returned');

-- --------------------------------------------------------

--
-- Table structure for table `asset_requests`
--

CREATE TABLE `asset_requests` (
  `request_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `equipment_type` varchar(50) NOT NULL,
  `priority` varchar(20) NOT NULL DEFAULT 'Normal',
  `justification` text NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'Pending',
  `request_date` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `asset_requests`
--

INSERT INTO `asset_requests` (`request_id`, `user_id`, `equipment_type`, `priority`, `justification`, `status`, `request_date`) VALUES
(1, 1, 'Laptop', 'Low', 'f', 'Rejected', '2026-10-15'),
(2, 1, 'Monitor', 'Low', 'd', 'Rejected', '2026-10-15'),
(3, 1, 'Desktop Computer', 'High', 'need help', 'Approved', '2026-10-15'),
(4, 1, 'Monitor', 'Normal', 'Need an additional monitor for work.', 'Approved', '2026-10-15'),
(5, 1, 'Mouse', 'High', 'Need a replacement.', 'Approved', '2026-10-15'),
(6, 1, 'Mouse', 'Normal', 'Need new one', 'Approved', '2026-11-12'),
(7, 1, 'Laptop', 'High', 'Need a laptop for daily work tasks and project assignments.', 'Approved', '2026-11-12'),
(8, 1, 'Monitor', 'High', 'required', 'Approved', '2026-11-12'),
(9, 1, 'Laptop', 'High', 'Need one', 'Approved', '2026-11-12'),
(10, 1, 'Monitor', 'High', 'I need an additional monitor to improve productivity and manage multiple work applications.', 'Approved', '2026-12-04'),
(11, 1, 'Laptop', 'High', 'A laptop is required to complete daily work responsibilities and access company resources.', 'Rejected', '2026-12-04');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` varchar(30) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `name`, `email`, `password_hash`, `role`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Alex Johnson', 'employee@itam.com', '$2y$10$6gfNX/6cL4r5/si.aHS9A.sPrpTZuVJz3QPRmPJ/Pnw9BUs8hSU/a', 'Employee', 1, '2026-12-04 00:55:22', '2026-12-04 00:55:22'),
(2, 'Jordan Smith', 'manager@itam.com', '$2y$10$Soa/QaJOWwikm7rhrS76xOCmMu4BWQ4nZC0af6aVHIwG9S4pJ0jva', 'Manager', 1, '2026-12-04 00:55:22', '2026-12-04 00:55:22'),
(3, 'IT Staff User', 'itstaff@itam.com', '$2y$10$ZlvigLNef6iNIx.VTrW/su3u2AKwK5abilUq6CSFa/f/erJZmsggu', 'IT Staff', 1, '2026-12-04 00:55:22', '2026-12-04 00:55:22'),
(4, 'System Administrator', 'admin@itam.com', '$2y$10$QxxagEUD7XDhlbGEO33RDO5r7PXzJOrVfrpZnJIWhL2GW8OYBPJDK', 'Administrator', 1, '2026-12-04 00:56:45', '2026-12-04 00:56:45'),
(5, 'Taylor Morgan', 'taylor@itam.com', '$2y$10$LgE3.1wnQQ745MBNDFKZFev99y7f9W5L1FP574gs9Tmemfg1FKEeK', 'Employee', 1, '2026-12-04 01:06:41', '2026-12-04 02:07:45'),
(6, 'Casey Williams', 'casey@itam.com', '$2y$10$e7rbntgU5PN5qic/3vBIZ..uW5BRBzYqkuqAAjOUlCyuFJSxxeBQe', 'Manager', 1, '2026-12-04 18:23:33', '2026-12-04 18:26:25');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `assets`
--
ALTER TABLE `assets`
  ADD PRIMARY KEY (`asset_id`),
  ADD UNIQUE KEY `asset_tag` (`asset_tag`),
  ADD KEY `fk_asset_retired_by` (`retired_by`);

--
-- Indexes for table `asset_assignments`
--
ALTER TABLE `asset_assignments`
  ADD PRIMARY KEY (`assignment_id`),
  ADD UNIQUE KEY `unique_request_assignment` (`request_id`),
  ADD KEY `asset_id` (`asset_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `asset_requests`
--
ALTER TABLE `asset_requests`
  ADD PRIMARY KEY (`request_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `assets`
--
ALTER TABLE `assets`
  MODIFY `asset_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `asset_assignments`
--
ALTER TABLE `asset_assignments`
  MODIFY `assignment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `asset_requests`
--
ALTER TABLE `asset_requests`
  MODIFY `request_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `assets`
--
ALTER TABLE `assets`
  ADD CONSTRAINT `fk_asset_retired_by` FOREIGN KEY (`retired_by`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `asset_assignments`
--
ALTER TABLE `asset_assignments`
  ADD CONSTRAINT `asset_assignments_ibfk_1` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`asset_id`),
  ADD CONSTRAINT `asset_assignments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `fk_assignment_request` FOREIGN KEY (`request_id`) REFERENCES `asset_requests` (`request_id`);

--
-- Constraints for table `asset_requests`
--
ALTER TABLE `asset_requests`
  ADD CONSTRAINT `asset_requests_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
