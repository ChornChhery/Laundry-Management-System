








SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+07:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;











CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `booking_reference` varchar(50) NOT NULL,
  `username` varchar(100) NOT NULL,
  `machine_name` varchar(100) NOT NULL,
  `booking_date` datetime DEFAULT current_timestamp(),
  `start_time` datetime DEFAULT NULL,
  `end_time` datetime DEFAULT NULL,
  `usage_status` enum('Waiting','In progress','Completed','Incomplete') DEFAULT 'Waiting',
  `amount` decimal(8,2) DEFAULT NULL COMMENT 'Price charged at booking time',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;





INSERT INTO `bookings` (`id`, `booking_reference`, `username`, `machine_name`, `booking_date`, `start_time`, `end_time`, `usage_status`, `created_at`, `updated_at`) VALUES
(1, 'BOOK_6974873735e2f', 'jame', 'Hatari', '2026-01-24 15:47:51', '2026-01-24 16:00:41', '2026-01-24 16:30:41', 'Completed', '2026-01-24 08:47:51', '2026-01-24 09:31:29'),
(2, 'BOOK_6974891090993', 'jame', 'LG', '2026-01-24 15:55:44', NULL, NULL, 'Incomplete', '2026-01-24 08:55:44', '2026-01-24 09:27:16'),
(3, 'BOOK_69748a8fe450e', 'jame', 'LG1', '2026-01-24 16:02:07', '2026-01-24 16:02:10', '2026-01-24 16:12:10', 'Completed', '2026-01-24 09:02:07', '2026-01-24 09:13:12'),
(4, 'BOOK_69748be753d4d', 'jame', 'Hatari1', '2026-01-24 16:07:51', '2026-01-24 16:07:57', '2026-01-24 16:37:57', 'Completed', '2026-01-24 09:07:51', '2026-01-24 09:37:57'),
(5, 'BOOK_69748d30aafeb', 'jame1', 'Oppo', '2026-01-24 16:13:20', '2026-01-24 16:13:32', '2026-01-24 16:15:32', 'Completed', '2026-01-24 09:13:20', '2026-01-24 09:27:16'),
(6, 'BOOK_6974908837577', 'jame', 'Oppo', '2026-01-24 16:27:36', '2026-01-24 16:27:39', '2026-01-24 16:29:39', 'Completed', '2026-01-24 09:27:36', '2026-01-24 09:29:40'),
(7, 'BOOK_6974918c25f73', 'jame', 'Oppo', '2026-01-24 16:31:56', '2026-01-24 16:32:00', '2026-01-24 16:34:00', 'Completed', '2026-01-24 09:31:56', '2026-01-24 09:34:05'),
(8, 'BOOK_69749291c3e30', 'jame', 'Oppo', '2026-01-24 16:36:17', '2026-01-24 16:36:20', '2026-01-24 16:38:20', 'Completed', '2026-01-24 09:36:17', '2026-01-24 09:38:20'),
(9, 'BOOK_697492ca4535a', 'jame', 'LG', '2026-01-24 16:37:14', '2026-01-24 16:37:52', '2026-01-24 16:57:52', 'Completed', '2026-01-24 09:37:14', '2026-01-24 10:01:00'),
(10, 'BOOK_697493f27320e', 'jame', 'Oppo', '2026-01-24 16:42:10', '2026-01-24 16:42:14', '2026-01-24 16:44:14', 'Completed', '2026-01-24 09:42:10', '2026-01-24 09:44:15'),
(11, 'BOOK_6974950be13df', 'jame', 'Oppo', '2026-01-24 16:46:51', '2026-01-24 16:46:54', '2026-01-24 16:48:54', 'Completed', '2026-01-24 09:46:51', '2026-01-24 09:48:55'),
(12, 'BOOK_6974969c97704', 'jame1', 'Xoami', '2026-01-24 16:53:32', '2026-01-24 16:53:36', '2026-01-24 16:55:36', 'Completed', '2026-01-24 09:53:32', '2026-01-24 09:55:36'),
(13, 'BOOK_6974985e800ff', 'jame1', 'Oppo', '2026-01-24 17:01:02', '2026-01-24 17:01:04', '2026-01-24 17:03:04', 'Completed', '2026-01-24 10:01:02', '2026-01-24 10:07:50'),
(14, 'BOOK_69749a05d5077', 'jame1', 'Oppo', '2026-01-24 17:08:05', '2026-01-24 17:08:07', '2026-01-24 17:10:07', 'Completed', '2026-01-24 10:08:05', '2026-01-24 10:10:12'),
(15, 'BOOK_69749a21460d6', 'jame1', 'Xoami', '2026-01-24 17:08:33', '2026-01-24 17:08:37', '2026-01-24 17:10:37', 'Completed', '2026-01-24 10:08:33', '2026-01-24 10:10:44'),
(16, 'BOOK_69749ab99f773', 'jame1', 'Oppo', '2026-01-24 17:11:05', '2026-01-24 17:11:07', '2026-01-24 17:13:07', 'Completed', '2026-01-24 10:11:05', '2026-01-24 10:51:53');







CREATE TABLE `machine_types` (
  `serial_number` varchar(50) NOT NULL,
  `capacity` decimal(5,2) NOT NULL COMMENT 'Capacity in kg',
  `price_per_use` decimal(8,2) NOT NULL COMMENT 'Price per use in currency',
  `washing_time` int(11) NOT NULL COMMENT 'Washing time in minutes',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;





INSERT INTO `machine_types` (`serial_number`, `capacity`, `price_per_use`, `washing_time`, `created_at`) VALUES
('A1', 10.00, 15.00, 2, '2026-01-24 09:10:08'),
('Hata12', 20.00, 35.00, 30, '2026-01-24 08:46:23'),
('Hata121', 20.00, 35.00, 30, '2026-01-24 09:01:19'),
('LG2017', 15.00, 30.00, 20, '2026-01-24 08:45:39'),
('LG20171', 25.00, 40.00, 10, '2026-01-24 09:01:50'),
('O1', 5.00, 12.00, 2, '2026-01-24 09:10:32');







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
  `profile_picture` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;





INSERT INTO `users` (`id`, `username`, `password`, `email`, `full_name`, `phone`, `profile_image`, `created_at`, `updated_at`, `role`, `profile_picture`) VALUES
(1, 'admin@jamoon', '$2y$10$TE5V9.c..wNoOVxbx9vGT.dQ1VzbojPcqDMUFNGDBhZlG.yLPva/K', 'admin@jamoon.com', 'Administrator', NULL, 'assets/images/profiles/default.png', '2026-01-24 08:26:52', '2026-01-24 08:40:22', 'admin', NULL),
(2, 'jame', '$2y$10$g2GieP6ZRqR73j.kpIr1o.mGQdr/r2OuEygJDVRd.evqnxTNcAqpm', NULL, NULL, NULL, 'assets/images/profiles/default.png', '2026-01-24 08:40:36', '2026-01-24 08:40:36', 'user', NULL),
(3, 'jame1', '$2y$10$.b/cFZtHs/zsdzCmQkG0sO5w3zipFcb2veU101bg.TqttUJE5L5eW', NULL, NULL, NULL, 'assets/images/profiles/default.png', '2026-01-24 09:13:02', '2026-01-24 09:13:02', 'user', NULL),
(4, 'jame2', '$2y$10$yO9QfT2Ic2XTiTIQAN/.FOFmCBNmIdz6UkApzQUJSwBLM0J94C1ve', NULL, NULL, NULL, 'assets/images/profiles/default.png', '2026-01-24 13:22:04', '2026-01-24 13:22:04', 'user', NULL),
(5, 'user@test', '$2y$10$eMVgWhSb0AqT8Q89N2PWbOycLIgSQeLS.kNw7Zmtjelf5I.qLTq1y', NULL, NULL, NULL, 'assets/images/profiles/default.png', '2026-01-24 08:40:36', '2026-01-24 08:40:36', 'user', NULL);







CREATE TABLE `washing_machines` (
  `machine_name` varchar(100) NOT NULL,
  `serial_number` varchar(50) NOT NULL,
  `machine_images` varchar(255) NOT NULL,
  `status` enum('Available','Waiting','In progress','Incomplete','Completed','Empty','Out of service','In use','Removed') DEFAULT 'Available'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;





INSERT INTO `washing_machines` (`machine_name`, `serial_number`, `machine_images`, `status`) VALUES
('Hatari', 'Hata12', 'assets/images/machines/1769244383_washing-machine.png', 'Available'),
('Hatari1', 'Hata121', 'assets/images/machines/1769245279_washing-machine.png', 'Available'),
('LG', 'LG2017', 'assets/images/machines/1769244339_washing-machine.png', 'Available'),
('LG1', 'LG20171', 'assets/images/machines/1769245310_washing-machine.png', 'Available'),
('Oppo', 'O1', 'assets/images/machines/1769245832_washing-machine.png', 'Available'),
('Xoami', 'A1', 'assets/images/machines/1769245808_washing-machine.png', 'Available');




CREATE TABLE `service_orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_reference` varchar(50) NOT NULL,
  `username` varchar(100) NOT NULL,
  `service_type` varchar(50) NOT NULL,
  `fulfillment_type` enum('pickup_delivery','drop_off') NOT NULL DEFAULT 'pickup_delivery',
  `pickup_address` text DEFAULT NULL,
  `delivery_address` text DEFAULT NULL,
  `scheduled_at` datetime NOT NULL,
  `quantity_kg` decimal(5,2) NOT NULL DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `price_estimate` decimal(10,2) NOT NULL DEFAULT 0.00,
  `payment_status` enum('unpaid','paid','refunded') NOT NULL DEFAULT 'unpaid',
  `order_status` enum('Scheduled','Picked up','Washing','Drying','Folding','Ready','Out for delivery','Delivered','Cancelled') NOT NULL DEFAULT 'Scheduled',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `order_reference` (`order_reference`),
  KEY `username` (`username`),
  KEY `order_status` (`order_status`),
  KEY `scheduled_at` (`scheduled_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;




CREATE TABLE `service_order_status_history` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `status` varchar(50) NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;




INSERT INTO `service_orders` (`id`, `order_reference`, `username`, `service_type`, `fulfillment_type`, `pickup_address`, `delivery_address`, `scheduled_at`, `quantity_kg`, `notes`, `price_estimate`, `payment_status`, `order_status`, `created_at`, `updated_at`) VALUES
(1, 'ORD_DEMO0001', 'user@test', 'wash_fold', 'pickup_delivery', '88/12 Sukhumvit Soi 24, Bangkok', '88/12 Sukhumvit Soi 24, Bangkok', DATE_ADD(CURDATE(), INTERVAL 10 HOUR), 5.50, 'Please use fragrance-free detergent.', 380.00, 'unpaid', 'Washing', NOW() - INTERVAL 2 HOUR, NOW() - INTERVAL 30 MINUTE),
(2, 'ORD_DEMO0002', 'user@test', 'wash_only', 'drop_off', NULL, NULL, DATE_ADD(DATE_SUB(CURDATE(), INTERVAL 3 DAY), INTERVAL 9 HOUR), 4.00, NULL, 160.00, 'paid', 'Delivered', NOW() - INTERVAL 3 DAY, NOW() - INTERVAL 2 DAY);




INSERT INTO `service_order_status_history` (`order_id`, `status`, `note`, `created_by`, `created_at`)
SELECT `id`, 'Scheduled', 'Order placed', 'user@test', NOW() - INTERVAL 2 HOUR FROM `service_orders` WHERE `order_reference` = 'ORD_DEMO0001';
INSERT INTO `service_order_status_history` (`order_id`, `status`, `note`, `created_by`, `created_at`)
SELECT `id`, 'Picked up', 'Driver collected the bag', 'staff', NOW() - INTERVAL 1 HOUR FROM `service_orders` WHERE `order_reference` = 'ORD_DEMO0001';
INSERT INTO `service_order_status_history` (`order_id`, `status`, `note`, `created_by`, `created_at`)
SELECT `id`, 'Washing', 'Wash cycle started', 'staff', NOW() - INTERVAL 30 MINUTE FROM `service_orders` WHERE `order_reference` = 'ORD_DEMO0001';

INSERT INTO `service_order_status_history` (`order_id`, `status`, `note`, `created_by`, `created_at`)
SELECT `id`, 'Scheduled', 'Order placed', 'user@test', NOW() - INTERVAL 3 DAY FROM `service_orders` WHERE `order_reference` = 'ORD_DEMO0002';
INSERT INTO `service_order_status_history` (`order_id`, `status`, `note`, `created_by`, `created_at`)
SELECT `id`, 'Picked up', 'Dropped off at the store', 'staff', NOW() - INTERVAL 3 DAY + INTERVAL 1 HOUR FROM `service_orders` WHERE `order_reference` = 'ORD_DEMO0002';
INSERT INTO `service_order_status_history` (`order_id`, `status`, `note`, `created_by`, `created_at`)
SELECT `id`, 'Washing', 'Wash cycle started', 'staff', NOW() - INTERVAL 3 DAY + INTERVAL 2 HOUR FROM `service_orders` WHERE `order_reference` = 'ORD_DEMO0002';
INSERT INTO `service_order_status_history` (`order_id`, `status`, `note`, `created_by`, `created_at`)
SELECT `id`, 'Drying', 'Tumble dried', 'staff', NOW() - INTERVAL 3 DAY + INTERVAL 3 HOUR FROM `service_orders` WHERE `order_reference` = 'ORD_DEMO0002';
INSERT INTO `service_order_status_history` (`order_id`, `status`, `note`, `created_by`, `created_at`)
SELECT `id`, 'Folding', 'Folded and packed', 'staff', NOW() - INTERVAL 3 DAY + INTERVAL 4 HOUR FROM `service_orders` WHERE `order_reference` = 'ORD_DEMO0002';
INSERT INTO `service_order_status_history` (`order_id`, `status`, `note`, `created_by`, `created_at`)
SELECT `id`, 'Ready', 'Ready for pickup', 'staff', NOW() - INTERVAL 3 DAY + INTERVAL 5 HOUR FROM `service_orders` WHERE `order_reference` = 'ORD_DEMO0002';
INSERT INTO `service_order_status_history` (`order_id`, `status`, `note`, `created_by`, `created_at`)
SELECT `id`, 'Delivered', 'Collected by customer', 'staff', NOW() - INTERVAL 2 DAY FROM `service_orders` WHERE `order_reference` = 'ORD_DEMO0002';








ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `booking_reference` (`booking_reference`),
  ADD KEY `username` (`username`),
  ADD KEY `machine_name` (`machine_name`);




ALTER TABLE `machine_types`
  ADD PRIMARY KEY (`serial_number`);




ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);




ALTER TABLE `washing_machines`
  ADD PRIMARY KEY (`machine_name`),
  ADD KEY `serial_number` (`serial_number`);








ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;




ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;








ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`username`) REFERENCES `users` (`username`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`machine_name`) REFERENCES `washing_machines` (`machine_name`) ON DELETE CASCADE ON UPDATE CASCADE;




ALTER TABLE `washing_machines`
  ADD CONSTRAINT `washing_machines_ibfk_1` FOREIGN KEY (`serial_number`) REFERENCES `machine_types` (`serial_number`) ON DELETE CASCADE ON UPDATE CASCADE;




















ALTER TABLE `service_orders`
  ADD CONSTRAINT `service_orders_ibfk_1` FOREIGN KEY (`username`) REFERENCES `users` (`username`) ON DELETE CASCADE ON UPDATE CASCADE;




ALTER TABLE `service_order_status_history`
  ADD CONSTRAINT `service_order_status_history_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `service_orders` (`id`) ON DELETE CASCADE;
UPDATE `bookings` b
  JOIN `washing_machines` w ON w.machine_name = b.machine_name
  JOIN `machine_types` m ON m.serial_number = w.serial_number
  SET b.amount = m.price_per_use
  WHERE b.amount IS NULL;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
