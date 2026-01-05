-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 31, 2025 at 12:48 PM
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
-- Database: `app_database`
--

-- --------------------------------------------------------

--
-- Table structure for table `contacts`
--

CREATE TABLE `contacts` (
  `id` int(11) UNSIGNED NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `mobile_no` varchar(20) NOT NULL,
  `email` varchar(100) NOT NULL,
  `message` text NOT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `contacts`
--

INSERT INTO `contacts` (`id`, `first_name`, `last_name`, `mobile_no`, `email`, `message`, `submitted_at`) VALUES
(1, 'THOTAPALLI', 'SANTHOSH REDDY', '8978070558', 'santhoshreddythotapalli@gmail.com', 'ho', '2025-10-08 05:54:52'),
(2, 'Santhosh', 'Thotapalli', '8978070558', 'john.doe@example.com', 'asdfghjkl;\'\r\n', '2025-10-13 09:56:13');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `partner_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `type` varchar(50) NOT NULL DEFAULT 'primary',
  `is_new` tinyint(1) DEFAULT 1,
  `timestamp` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `partners`
--

CREATE TABLE `partners` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `service_type` varchar(100) NOT NULL DEFAULT 'General',
  `photo_url` varchar(255) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `first_name` varchar(50) DEFAULT '',
  `last_name` varchar(50) DEFAULT '',
  `phone_number` varchar(20) DEFAULT '',
  `partner_image_url` varchar(255) DEFAULT '',
  `partner_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `partners`
--

INSERT INTO `partners` (`id`, `name`, `username`, `email`, `phone`, `address`, `service_type`, `photo_url`, `password`, `first_name`, `last_name`, `phone_number`, `partner_image_url`, `partner_status`) VALUES
(41, 'teja', 'tejasai', 'teja@gmail.com', '+917418529630', '', 'General', 'https://via.placeholder.com/30', '$2y$10$fCIfehD5bcMmPy/Ab539N.RtlCWdccKiaQXZsQe7GnFd2y4bbzSze', '', '', '', '', 'Pending'),
(42, 'Teja sai', 'tejaa16', 'tejaa@gmail.com', '7418529630', 'nellore', 'Catering', NULL, '$2y$10$P.k4RKITV6Uk1okaEw6UouqyUucObNV6xM.ZEjx.8MQ9Vz6QuYI7.', '', '', '', '', 'Pending'),
(43, 'test2', 'test2', 'test55@gmail.com', '+919638527410', NULL, 'General', NULL, '$2y$10$ON9PQ2m26fFYWA0uJrwQn..5c1CpStOn552utPm/DcKFYYcVAWHqO', '', '', '', '', 'Pending'),
(44, 'test66', 'test66', 'test66@gmail.com', '+918529637410', NULL, 'General', NULL, '$2y$10$do9tCde/fpc0bIEd1/5u2u27lbaMAP5PFZt4YuS3C5orXEJcYOndK', '', '', '', '', 'Pending');

-- --------------------------------------------------------

--
-- Table structure for table `partner_applications`
--

CREATE TABLE `partner_applications` (
  `id` int(11) UNSIGNED NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `address` text DEFAULT NULL,
  `service_type` varchar(100) NOT NULL,
  `document_path` varchar(255) DEFAULT NULL,
  `application_status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `partner_applications`
--

INSERT INTO `partner_applications` (`id`, `first_name`, `last_name`, `email`, `phone`, `address`, `service_type`, `document_path`, `application_status`, `submitted_at`) VALUES
(17, 'teja', 'sai', 'teja@gmail.com', '7418529630', 'nellore', 'Photography', 'partner_documents/doc_68efd20eb3e24.png', 'Approved', '2025-10-15 16:55:42'),
(18, 'test55', '55', 'test55@gmail.com', '9638527410', 'kurnool', 'Event Management', 'partner_documents/doc_68ff8f1f386e2.png', 'Approved', '2025-10-27 15:26:23'),
(19, 'test', '66', 'test66@gmail.com', '8529637410', 'Alahari nagar,Chinthareddy palem,Nelllore', 'Catering', 'partner_documents/doc_690251245d1ca.jpg', 'Approved', '2025-10-29 17:38:44');

-- --------------------------------------------------------

--
-- Table structure for table `service_bookings`
--

CREATE TABLE `service_bookings` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `event_type` varchar(100) NOT NULL,
  `booking_date` date NOT NULL,
  `service_name` varchar(50) NOT NULL,
  `location` varchar(200) NOT NULL,
  `status` enum('Pending','Confirmed','Cancelled') DEFAULT 'Pending',
  `cost` decimal(10,2) NOT NULL,
  `contact_phone` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `notes` text DEFAULT NULL,
  `partner_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `service_bookings`
--

INSERT INTO `service_bookings` (`id`, `user_id`, `event_type`, `booking_date`, `service_name`, `location`, `status`, `cost`, `contact_phone`, `created_at`, `notes`, `partner_id`) VALUES
(17, 17, 'Family Functions', '2025-10-24', 'Events', 'nellore ap', 'Confirmed', 24139.00, '+919638527410', '2025-10-24 09:14:57', 'approve', 43),
(18, 17, 'Professional Portraits', '2025-10-24', 'Photography', 'tirupati,ap', 'Confirmed', 12915.00, '+919638527410', '2025-10-24 09:15:33', 'ok', 41),
(19, 17, 'Re-release', '2025-10-27', 'Events', 'kurnool', 'Pending', 22818.00, '+919638527410', '2025-10-27 15:28:09', NULL, NULL),
(27, 17, 'Wedding Shoot', '2025-10-27', 'Photography', 'nellore ap', 'Pending', 12876.00, '+919638527410', '2025-10-27 15:34:30', NULL, NULL),
(28, 17, 'Cocktail Reception', '2025-10-29', 'Catering', 'nellore ap', 'Pending', 15776.00, '+919638527410', '2025-10-29 17:15:54', NULL, NULL),
(29, 17, 'Cocktail Reception', '2025-10-29', 'Catering', 'tirupati,ap', 'Pending', 17468.00, '+919638527410', '2025-10-29 17:16:03', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `photo_url` varchar(255) DEFAULT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `username`, `email`, `phone`, `address`, `photo_url`, `password`) VALUES
(1, 'Santhosh reddy Thotapalli', 'santhoshreddy24', 'test@gmail.com', '+918978070558', 'Alahari nagar,Chinthareddy palem,Nelllore', 'data:image/jpeg;base64,/9j/4QBqRXhpZgAATU0AKgAAAAgABAEAAAQAAAABAAAHrgEBAAQAAAABAAAQAIdpAAQAAAABAAAAPgESAAMAAAABAAgAAAAAAAAAAZIIAAQAAAABAAAAAAAAAAAAAQESAAMAAAABAAgAAAAAAAD/4AAQSkZJRgABAQAAAQABAAD/2wBDAAYEBQYFBAYGBQYHBwYIChAKCgkJChQODwwQFxQYGBcUFhYaHSUfGhsj', '$2y$10$KuUykRy.0Jkm1vFWfgTzvOlBNYsIiYRJKmXKM5prwzqWzoplNsE2W'),
(2, 'THOTAPALLI SANTHOSH REDDY', '', 'test2@gmail.com', '+918978070558', NULL, NULL, '$2y$10$gj9AmWVJeXfpgpwcJTTpke0M6lSMBrl0GHYQCldifbAZgNa96Yi4C'),
(17, 'test1', 'test1', 'test1@gmail.com', '+919638527410', '', NULL, '$2y$10$8E.O6OxStdT55FzCan2vnO2ad1IWltkTKn0fwoqomtUXDl66JiS7a');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `contacts`
--
ALTER TABLE `contacts`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `partner_id` (`partner_id`);

--
-- Indexes for table `partners`
--
ALTER TABLE `partners`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `partner_applications`
--
ALTER TABLE `partner_applications`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `service_bookings`
--
ALTER TABLE `service_bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_partner_id` (`partner_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_booking_date` (`booking_date`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `contacts`
--
ALTER TABLE `contacts`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `partners`
--
ALTER TABLE `partners`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=45;

--
-- AUTO_INCREMENT for table `partner_applications`
--
ALTER TABLE `partner_applications`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `service_bookings`
--
ALTER TABLE `service_bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`partner_id`) REFERENCES `partners` (`id`);

--
-- Constraints for table `service_bookings`
--
ALTER TABLE `service_bookings`
  ADD CONSTRAINT `service_bookings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
