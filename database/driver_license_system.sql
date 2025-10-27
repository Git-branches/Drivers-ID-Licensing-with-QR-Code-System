-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 19, 2025 at 07:37 AM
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
-- Database: `driver_license_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `applications`
--

CREATE TABLE `applications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `date_of_birth` date NOT NULL,
  `height` decimal(3,2) DEFAULT NULL,
  `weight` decimal(5,1) DEFAULT NULL,
  `gender` enum('male','female','other') NOT NULL,
  `address` text NOT NULL,
  `phone` varchar(20) NOT NULL,
  `email` varchar(100) NOT NULL,
  `license_type` enum('non_professional','professional') NOT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `id_proof_path` varchar(255) DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `admin_notes` text DEFAULT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `reviewed_by` int(11) DEFAULT NULL,
  `processed_at` datetime DEFAULT NULL,
  `processed_by` int(11) DEFAULT NULL,
  `license_number` varchar(20) DEFAULT NULL,
  `pickup_ready` enum('no','yes') DEFAULT 'no',
  `issue_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `document_path` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `applications`
--
ALTER TABLE applications ADD signature_path VARCHAR(255) DEFAULT NULL;
INSERT INTO `applications` (`id`, `user_id`, `full_name`, `date_of_birth`, `height`, `weight`, `gender`, `address`, `phone`, `email`, `license_type`, `photo_path`, `id_proof_path`, `status`, `admin_notes`, `submitted_at`, `reviewed_at`, `reviewed_by`, `processed_at`, `processed_by`, `license_number`, `pickup_ready`, `issue_date`, `expiry_date`, `document_path`) VALUES
(10, 2, 'Policarpio, Ronel , Bading', '2003-10-21', 1.65, 65.0, 'female', 'TUPI LAND OF BADING', '09929216022', 'ejromero195@gmail.com', 'professional', 'Uploads/photos/photo_2_1760850717.jpg', 'Uploads/documents/id_2_1760850717.jpg', 'approved', '', '2025-10-19 05:11:57', NULL, NULL, '2025-10-19 13:13:12', NULL, 'D23-52-250770', 'yes', '2025-10-19', '2028-10-19', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('user','admin') DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `created_at`, `updated_at`) VALUES
(1, 'admin', 'admin@license.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '2025-10-17 14:02:48', '2025-10-17 14:02:48'),
(2, 'ej', 'ejromero294@gmail.com', '$2y$10$7i4KeayRAw3VhP63m6fSk.d.Drgbk9uRW5woYCCGkLf1pT4Wu6dpC', 'user', '2025-10-17 14:14:45', '2025-10-17 14:14:45');

--
-- Indexes for dumped tables
--
CREATE TABLE renewals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    license_number VARCHAR(50),
    submitted_at DATETIME NOT NULL,
    status ENUM('pending', 'approved', 'rejected') NOT NULL,
    new_expiry_date DATE,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE violations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    license_number VARCHAR(50),
    violation_type VARCHAR(100) NOT NULL,
    description TEXT,
    violation_date DATETIME NOT NULL,
    status ENUM('pending', 'paid', 'disputed', 'resolved') NOT NULL DEFAULT 'pending',
    fine_amount DECIMAL(10, 2) NOT NULL,
    resolved_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Sample data
INSERT INTO violations (user_id, license_number, violation_type, description, violation_date, status, fine_amount, resolved_at) VALUES
(1, 'ABC12345', 'Speeding', 'Exceeded speed limit by 20 mph on Hwy 101', '2025-10-01 14:30:00', 'pending', 150.00, NULL),
(1, 'ABC12345', 'Red Light Violation', 'Ran red light at Main St', '2025-09-15 09:15:00', 'resolved', 200.00, '2025-10-10 10:00:00'),
(2, NULL, 'Parking Violation', 'Parked in no-parking zone', '2025-10-05 12:00:00', 'pending', 50.00, NULL);
-- Indexes for table `applications`
--

CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    violation_id INT NOT NULL,
    user_id INT NOT NULL,
    payment_method ENUM('credit_card', 'paypal', 'bank_transfer') NOT NULL,
    payment_details JSON NOT NULL,
    payment_reference VARCHAR(100),
    payment_date DATETIME NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'completed', 'failed') DEFAULT 'pending',
    FOREIGN KEY (violation_id) REFERENCES violations(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

ALTER TABLE `applications`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `license_number` (`license_number`),
  ADD KEY `reviewed_by` (`reviewed_by`),
  ADD KEY `idx_application_status` (`status`),
  ADD KEY `idx_application_user` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_user_role` (`role`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `applications`
--
ALTER TABLE `applications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `applications`
--
ALTER TABLE `applications`
  ADD CONSTRAINT `applications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `applications_ibfk_2` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
