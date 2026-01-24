-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jan 24, 2026 at 04:42 PM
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
-- Database: `jamoon_laundry`
--

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `booking_reference` varchar(50) NOT NULL,
  `username` varchar(100) NOT NULL,
  `machine_name` varchar(100) NOT NULL,
  `booking_date` datetime DEFAULT current_timestamp(),
  `start_time` datetime DEFAULT NULL,
  `end_time` datetime DEFAULT NULL,
  `usage_status` enum('รอเริ่มทำงาน','กำลังทำงาน','เสร็จสิ้น','ไม่เสร็จ') DEFAULT 'รอเริ่มทำงาน',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `booking_reference`, `username`, `machine_name`, `booking_date`, `start_time`, `end_time`, `usage_status`, `created_at`, `updated_at`) VALUES
(1, 'BOOK_6974873735e2f', 'jame', 'Hatari', '2026-01-24 15:47:51', '2026-01-24 16:00:41', '2026-01-24 16:30:41', 'เสร็จสิ้น', '2026-01-24 08:47:51', '2026-01-24 09:31:29'),
(2, 'BOOK_6974891090993', 'jame', 'LG', '2026-01-24 15:55:44', NULL, NULL, 'ไม่เสร็จ', '2026-01-24 08:55:44', '2026-01-24 09:27:16'),
(3, 'BOOK_69748a8fe450e', 'jame', 'LG1', '2026-01-24 16:02:07', '2026-01-24 16:02:10', '2026-01-24 16:12:10', 'เสร็จสิ้น', '2026-01-24 09:02:07', '2026-01-24 09:13:12'),
(4, 'BOOK_69748be753d4d', 'jame', 'Hatari1', '2026-01-24 16:07:51', '2026-01-24 16:07:57', '2026-01-24 16:37:57', 'เสร็จสิ้น', '2026-01-24 09:07:51', '2026-01-24 09:37:57'),
(5, 'BOOK_69748d30aafeb', 'jame1', 'Oppo', '2026-01-24 16:13:20', '2026-01-24 16:13:32', '2026-01-24 16:15:32', 'เสร็จสิ้น', '2026-01-24 09:13:20', '2026-01-24 09:27:16'),
(6, 'BOOK_6974908837577', 'jame', 'Oppo', '2026-01-24 16:27:36', '2026-01-24 16:27:39', '2026-01-24 16:29:39', 'เสร็จสิ้น', '2026-01-24 09:27:36', '2026-01-24 09:29:40'),
(7, 'BOOK_6974918c25f73', 'jame', 'Oppo', '2026-01-24 16:31:56', '2026-01-24 16:32:00', '2026-01-24 16:34:00', 'เสร็จสิ้น', '2026-01-24 09:31:56', '2026-01-24 09:34:05'),
(8, 'BOOK_69749291c3e30', 'jame', 'Oppo', '2026-01-24 16:36:17', '2026-01-24 16:36:20', '2026-01-24 16:38:20', 'เสร็จสิ้น', '2026-01-24 09:36:17', '2026-01-24 09:38:20'),
(9, 'BOOK_697492ca4535a', 'jame', 'LG', '2026-01-24 16:37:14', '2026-01-24 16:37:52', '2026-01-24 16:57:52', 'เสร็จสิ้น', '2026-01-24 09:37:14', '2026-01-24 10:01:00'),
(10, 'BOOK_697493f27320e', 'jame', 'Oppo', '2026-01-24 16:42:10', '2026-01-24 16:42:14', '2026-01-24 16:44:14', 'เสร็จสิ้น', '2026-01-24 09:42:10', '2026-01-24 09:44:15'),
(11, 'BOOK_6974950be13df', 'jame', 'Oppo', '2026-01-24 16:46:51', '2026-01-24 16:46:54', '2026-01-24 16:48:54', 'เสร็จสิ้น', '2026-01-24 09:46:51', '2026-01-24 09:48:55'),
(12, 'BOOK_6974969c97704', 'jame1', 'Xoami', '2026-01-24 16:53:32', '2026-01-24 16:53:36', '2026-01-24 16:55:36', 'เสร็จสิ้น', '2026-01-24 09:53:32', '2026-01-24 09:55:36'),
(13, 'BOOK_6974985e800ff', 'jame1', 'Oppo', '2026-01-24 17:01:02', '2026-01-24 17:01:04', '2026-01-24 17:03:04', 'เสร็จสิ้น', '2026-01-24 10:01:02', '2026-01-24 10:07:50'),
(14, 'BOOK_69749a05d5077', 'jame1', 'Oppo', '2026-01-24 17:08:05', '2026-01-24 17:08:07', '2026-01-24 17:10:07', 'เสร็จสิ้น', '2026-01-24 10:08:05', '2026-01-24 10:10:12'),
(15, 'BOOK_69749a21460d6', 'jame1', 'Xoami', '2026-01-24 17:08:33', '2026-01-24 17:08:37', '2026-01-24 17:10:37', 'เสร็จสิ้น', '2026-01-24 10:08:33', '2026-01-24 10:10:44'),
(16, 'BOOK_69749ab99f773', 'jame1', 'Oppo', '2026-01-24 17:11:05', '2026-01-24 17:11:07', '2026-01-24 17:13:07', 'เสร็จสิ้น', '2026-01-24 10:11:05', '2026-01-24 10:51:53');

-- --------------------------------------------------------

--
-- Table structure for table `machine_types`
--

CREATE TABLE `machine_types` (
  `serial_number` varchar(50) NOT NULL,
  `capacity` decimal(5,2) NOT NULL COMMENT 'Capacity in kg',
  `price_per_use` decimal(8,2) NOT NULL COMMENT 'Price per use in currency',
  `washing_time` int(11) NOT NULL COMMENT 'Washing time in minutes',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `machine_types`
--

INSERT INTO `machine_types` (`serial_number`, `capacity`, `price_per_use`, `washing_time`, `created_at`) VALUES
('A1', 10.00, 15.00, 2, '2026-01-24 09:10:08'),
('Hata12', 20.00, 35.00, 30, '2026-01-24 08:46:23'),
('Hata121', 20.00, 35.00, 30, '2026-01-24 09:01:19'),
('LG2017', 15.00, 30.00, 20, '2026-01-24 08:45:39'),
('LG20171', 25.00, 40.00, 10, '2026-01-24 09:01:50'),
('O1', 5.00, 12.00, 2, '2026-01-24 09:10:32');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `full_name` varchar(255) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT 'assets/images/profiles/default.png',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `role` enum('user','admin') DEFAULT 'user',
  `profile_picture` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `email`, `full_name`, `phone`, `profile_image`, `created_at`, `updated_at`, `role`, `profile_picture`) VALUES
(1, 'admin@jamoon', 'jamoon&@jamoon', 'admin@jamoon.com', 'Administrator', NULL, 'assets/images/profiles/default.png', '2026-01-24 08:26:52', '2026-01-24 08:40:22', 'admin', NULL),
(2, 'jame', '$2y$10$g2GieP6ZRqR73j.kpIr1o.mGQdr/r2OuEygJDVRd.evqnxTNcAqpm', NULL, NULL, NULL, 'assets/images/profiles/default.png', '2026-01-24 08:40:36', '2026-01-24 08:40:36', 'user', NULL),
(3, 'jame1', '$2y$10$.b/cFZtHs/zsdzCmQkG0sO5w3zipFcb2veU101bg.TqttUJE5L5eW', NULL, NULL, NULL, 'assets/images/profiles/default.png', '2026-01-24 09:13:02', '2026-01-24 09:13:02', 'user', NULL),
(4, 'jame2', '$2y$10$yO9QfT2Ic2XTiTIQAN/.FOFmCBNmIdz6UkApzQUJSwBLM0J94C1ve', NULL, NULL, NULL, 'assets/images/profiles/default.png', '2026-01-24 13:22:04', '2026-01-24 13:22:04', 'user', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `washing_machines`
--

CREATE TABLE `washing_machines` (
  `machine_name` varchar(100) NOT NULL,
  `serial_number` varchar(50) NOT NULL,
  `machine_images` varchar(255) NOT NULL,
  `status` enum('ว่าง','รอเริ่มทำงาน','กำลังทำงาน','ไม่เสร็จ','เสร็จสิ้น','Empty') DEFAULT 'ว่าง'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `washing_machines`
--

INSERT INTO `washing_machines` (`machine_name`, `serial_number`, `machine_images`, `status`) VALUES
('Hatari', 'Hata12', 'assets/images/machines/1769244383_washing-machine.png', 'ว่าง'),
('Hatari1', 'Hata121', 'assets/images/machines/1769245279_washing-machine.png', 'ว่าง'),
('LG', 'LG2017', 'assets/images/machines/1769244339_washing-machine.png', 'ว่าง'),
('LG1', 'LG20171', 'assets/images/machines/1769245310_washing-machine.png', 'ว่าง'),
('Oppo', 'O1', 'assets/images/machines/1769245832_washing-machine.png', 'ว่าง'),
('Xoami', 'A1', 'assets/images/machines/1769245808_washing-machine.png', 'ว่าง');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `booking_reference` (`booking_reference`),
  ADD KEY `username` (`username`),
  ADD KEY `machine_name` (`machine_name`);

--
-- Indexes for table `machine_types`
--
ALTER TABLE `machine_types`
  ADD PRIMARY KEY (`serial_number`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `washing_machines`
--
ALTER TABLE `washing_machines`
  ADD PRIMARY KEY (`machine_name`),
  ADD KEY `serial_number` (`serial_number`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`username`) REFERENCES `users` (`username`) ON DELETE CASCADE,
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`machine_name`) REFERENCES `washing_machines` (`machine_name`) ON DELETE CASCADE;

--
-- Constraints for table `washing_machines`
--
ALTER TABLE `washing_machines`
  ADD CONSTRAINT `washing_machines_ibfk_1` FOREIGN KEY (`serial_number`) REFERENCES `machine_types` (`serial_number`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
