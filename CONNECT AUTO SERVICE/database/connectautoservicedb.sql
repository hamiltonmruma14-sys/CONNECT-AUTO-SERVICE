-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 06, 2025 at 02:26 PM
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
-- Database: `connectautoservicedb`
--

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `service_id` int(11) NOT NULL,
  `booking_date` datetime NOT NULL,
  `status` enum('pending','confirmed','completed') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `payment_status` enum('unpaid','partial','paid') DEFAULT 'unpaid',
  `total_amount` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `user_id`, `service_id`, `booking_date`, `status`, `created_at`, `payment_status`, `total_amount`) VALUES
(1, 4, 1, '2025-04-15 15:48:00', 'confirmed', '2025-04-15 12:48:41', 'unpaid', NULL),
(2, 4, 3, '2025-04-15 15:54:00', 'confirmed', '2025-04-15 12:54:47', 'unpaid', NULL),
(3, 4, 3, '2025-04-17 18:46:00', 'confirmed', '2025-04-16 15:46:47', 'unpaid', NULL),
(4, 5, 2, '2025-05-05 20:28:28', 'confirmed', '2025-05-05 17:28:28', 'unpaid', 10000.00),
(5, 5, 2, '2025-05-05 20:34:54', 'confirmed', '2025-05-05 17:34:54', 'unpaid', 10000.00),
(8, 5, 2, '2025-05-05 20:56:32', 'confirmed', '2025-05-05 17:56:32', 'unpaid', 1000000.00),
(9, 4, 1, '2025-05-05 21:07:12', 'confirmed', '2025-05-05 18:07:12', 'paid', 7000.00),
(10, 5, 1, '2025-05-05 21:07:20', 'confirmed', '2025-05-05 18:07:20', 'paid', 27000.00),
(11, 5, 1, '2025-05-24 17:37:51', 'confirmed', '2025-05-24 14:37:51', 'paid', 11000.00),
(12, 4, 8, '2025-06-05 21:09:40', 'confirmed', '2025-06-05 18:09:40', 'unpaid', 4000.00),
(13, 5, 9, '2025-06-05 21:29:17', 'confirmed', '2025-06-05 18:29:17', 'unpaid', 9000.00);

-- --------------------------------------------------------

--
-- Table structure for table `contact_requests`
--

CREATE TABLE `contact_requests` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `provider_id` int(11) NOT NULL,
  `service_id` int(11) NOT NULL,
  `booking_id` int(11) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `quoted_amount` decimal(10,2) DEFAULT NULL,
  `payment_status` enum('unquoted','quoted','paid') DEFAULT 'unquoted',
  `status` enum('pending','responded','completed') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `contact_requests`
--

INSERT INTO `contact_requests` (`id`, `user_id`, `provider_id`, `service_id`, `booking_id`, `message`, `quoted_amount`, `payment_status`, `status`, `created_at`) VALUES
(1, 4, 6, 2, NULL, 'flat tire  and i need your help now', NULL, 'unquoted', 'pending', '2025-04-06 08:17:18'),
(2, 4, 1, 2, NULL, 'tairi la mbele limeharibika', NULL, 'unquoted', 'pending', '2025-04-15 11:12:52'),
(3, 4, 9, 1, NULL, 'njooo lotima', NULL, 'unquoted', 'responded', '2025-04-15 12:41:35'),
(4, 4, 9, 3, NULL, 'brake za nyuma zimeisha so kesho saa kumi vvjk', NULL, 'unquoted', 'responded', '2025-04-15 12:53:38'),
(5, 4, 9, 3, NULL, 'ERTYUIOIUYTREHJKLKJHGFGJKLLKJHGFDFGHJOIUGFDHFDTGUFGH     NHFGGYGJHGYUIUYFGHFYDTDTIUYFTDYUIJHGYUJ           FYUIHGFFGUIIGCFGHCGHJHVHJKJ HJHGCGJHCGJGJN  GVHVHCHVH  GVHVHVJN   BBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBBB     GGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGGG   MMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMMM XXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX    XXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX 123456789087234567890987654323456789876543234567876543234567898765432345678765434567876543456787654323456787654', NULL, 'unquoted', 'responded', '2025-04-16 15:45:46'),
(6, 4, 9, 1, 9, 'mambo vip boss', 7000.00, 'paid', 'completed', '2025-04-18 14:07:36'),
(7, 5, 9, 2, NULL, 'gari inazingua tairi za nyuma', 10000.00, 'quoted', 'responded', '2025-04-20 09:40:33'),
(8, 5, 9, 2, 8, 'gari inazingua tairi za nyuma', 1000000.00, 'paid', 'completed', '2025-04-20 09:40:49'),
(9, 5, 9, 1, 10, 'BLANK', 27000.00, 'paid', 'responded', '2025-04-27 20:30:22'),
(10, 5, 9, 1, 11, 'ok nakuja 2mins', 11000.00, 'paid', 'responded', '2025-05-24 14:36:52'),
(11, 4, 9, 8, 12, 'sawa', 4000.00, 'quoted', 'responded', '2025-06-05 18:08:50'),
(12, 5, 9, 9, 13, 'sawa boss tunakuja chap', 9000.00, 'quoted', 'responded', '2025-06-05 18:27:56');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `booking_id` int(11) NOT NULL,
  `contact_request_id` int(11) DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `provider_id` int(11) NOT NULL,
  `service_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` enum('credit_card','mobile_money','cash','bank_transfer') NOT NULL,
  `transaction_id` varchar(100) DEFAULT NULL,
  `status` enum('pending','completed','failed','refunded') DEFAULT 'pending',
  `payment_date` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `booking_id`, `contact_request_id`, `user_id`, `provider_id`, `service_id`, `amount`, `payment_method`, `transaction_id`, `status`, `payment_date`, `created_at`) VALUES
(3, 11, NULL, 5, 9, 1, 11000.00, 'bank_transfer', 'PAY-68401d6c2afeb', 'completed', '2025-06-04 13:18:20', '2025-06-04 10:18:20'),
(4, 10, NULL, 5, 9, 1, 27000.00, 'mobile_money', 'PAY-68401f931508e', 'completed', '2025-06-04 13:27:31', '2025-06-04 10:27:31'),
(6, 8, 8, 5, 9, 2, 1000000.00, 'mobile_money', NULL, 'completed', '2025-06-04 13:41:34', '2025-06-04 10:41:34'),
(7, 9, NULL, 4, 9, 1, 7000.00, 'cash', 'PAY-68402354d365d', 'completed', '2025-06-04 13:43:32', '2025-06-04 10:43:32');

-- --------------------------------------------------------

--
-- Table structure for table `payment_gateways`
--

CREATE TABLE `payment_gateways` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `api_key` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment_receipts`
--

CREATE TABLE `payment_receipts` (
  `id` int(11) NOT NULL,
  `payment_id` int(11) NOT NULL,
  `receipt_number` varchar(50) NOT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payment_receipts`
--

INSERT INTO `payment_receipts` (`id`, `payment_id`, `receipt_number`, `file_path`, `created_at`) VALUES
(2, 3, 'RCPT-68401D6C2BCE7', NULL, '2025-06-04 10:18:20'),
(3, 4, 'RCPT-68401F93175C4', NULL, '2025-06-04 10:27:31'),
(4, 7, 'RCPT-68402354D3FA2', NULL, '2025-06-04 10:43:32');

-- --------------------------------------------------------

--
-- Table structure for table `services`
--

CREATE TABLE `services` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `icon_class` varchar(50) DEFAULT 'fas fa-car',
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `services`
--

INSERT INTO `services` (`id`, `name`, `description`, `price`, `icon_class`, `is_active`) VALUES
(1, 'Oil Change', 'Complete oil and filter replacement', 20000.00, 'fas fa-oil-can', 1),
(2, 'Tire Rotation', 'Tire rotation and pressure check', 50000.00, 'fas fa-tire', 1),
(3, 'Brake Inspection', 'Complete brake system inspection', 500000.00, 'fas fa-car-crash', 1),
(4, 'Oil Change & Fluid Checks', 'Premium synthetic/conventional oil changes with filter replacement', 20000.00, 'fas fa-oil-can', 1),
(5, 'Brake Inspection & Repair', 'Pad replacement, rotor resurfacing, and brake fluid flush', 50000.00, 'fas fa-car-crash', 1),
(6, 'Tire Services', 'Rotation, balancing, alignment, and flat repair', 30000.00, 'fas fa-tire', 1),
(7, 'Engine Diagnostics & Tune-Ups', 'Check engine light scans, spark plug replacement, and fuel system cleaning', 45000.00, 'fas fa-engine', 1),
(8, 'Battery Testing & Replacement', 'Free battery checks and corrosion cleaning', 35000.00, 'fas fa-battery', 1),
(9, 'AC & Heating System Repair', 'Coolant refills, compressor checks, and HVAC servicing', 40000.00, 'fas fa-snowflake', 1),
(10, 'Transmission Service', 'Fluid flush, filter replacement, and minor repairs', 60000.00, 'fas fa-cogs', 1),
(11, 'Suspension & Steering Repair', 'Shock/strut replacement and wheel alignment', 55000.00, 'fas fa-car-side', 1),
(12, 'Electrical System Repair', 'Alternator, starter, and wiring fixes', 48000.00, 'fas fa-bolt', 1);

-- --------------------------------------------------------

--
-- Table structure for table `service_providers`
--

CREATE TABLE `service_providers` (
  `id` int(11) NOT NULL,
  `business_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `location` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `services` varchar(255) NOT NULL,
  `rating` int(11) DEFAULT 3,
  `working_hours` varchar(50) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `service_providers`
--

INSERT INTO `service_providers` (`id`, `business_name`, `email`, `password`, `location`, `phone`, `services`, `rating`, `working_hours`, `photo`, `is_active`, `created_at`) VALUES
(1, 'Quick Auto Care', '', '', 'Downtown', '555-0101', '1,2,3', 4, 'Mon-Fri 8am-6pm', NULL, 1, '2025-03-27 09:08:14'),
(6, 'maguya pro mechanic', '', '', 'Dar es salaam', '0756019819', '1,2,3', 4, 'monday to saturday 24hrs', NULL, 1, '2025-04-06 08:14:15'),
(9, 'mbonde', 'mbonde@gmail.com', '$2y$10$KPQiOLD7mbdwICNpb0tlVeNy/48iJlY7kFYA/chKItjNzUeoy7Hom', 'himo', '0719660757', '1,2,3,4,5,6,8,9,10,12', 3, 'mon-friday 24hrs', NULL, 1, '2025-04-15 12:36:59');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reset_token` varchar(100) DEFAULT NULL,
  `token_expires` datetime DEFAULT NULL,
  `role` varchar(20) DEFAULT 'customer'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `created_at`, `reset_token`, `token_expires`, `role`) VALUES
(3, 'admin', 'hamiltonmruma14@gmail.com', 'admin', '2025-04-03 10:20:55', NULL, NULL, 'admin'),
(4, 'nasty', 'nasty1232@gmail.com', '$2y$10$U63uUSPzO9PwOg93fUTHbeTaFV5VT9.rpXmx7E62dUrviK1W346ku', '2025-04-03 13:41:06', NULL, NULL, 'customer'),
(5, 'pablo', 'pablo@gmail.com', '$2y$10$7gKuU0XtYXsLvN2S.VcV1uli81jOA.zVEocL.d6yA.Whb8ta77PwS', '2025-04-20 09:32:09', NULL, NULL, 'customer');

-- --------------------------------------------------------

--
-- Table structure for table `user_roles`
--

CREATE TABLE `user_roles` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `role_id` int(11) NOT NULL,
  `user_type` enum('admin','customer','service_provider') NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_roles`
--

INSERT INTO `user_roles` (`id`, `user_id`, `role_id`, `user_type`, `created_at`) VALUES
(1, 7, 3, 'service_provider', '2025-04-08 22:43:19'),
(2, 8, 3, 'service_provider', '2025-04-08 23:30:32'),
(3, 9, 3, 'service_provider', '2025-04-15 15:36:59');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `service_id` (`service_id`);

--
-- Indexes for table `contact_requests`
--
ALTER TABLE `contact_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `provider_id` (`provider_id`),
  ADD KEY `service_id` (`service_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `booking_id` (`booking_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `provider_id` (`provider_id`),
  ADD KEY `service_id` (`service_id`),
  ADD KEY `fk_payments_contact_request` (`contact_request_id`);

--
-- Indexes for table `payment_gateways`
--
ALTER TABLE `payment_gateways`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `payment_receipts`
--
ALTER TABLE `payment_receipts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `receipt_number` (`receipt_number`),
  ADD KEY `payment_id` (`payment_id`);

--
-- Indexes for table `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `service_providers`
--
ALTER TABLE `service_providers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `user_roles`
--
ALTER TABLE `user_roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_role` (`user_id`,`role_id`,`user_type`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `contact_requests`
--
ALTER TABLE `contact_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `payment_gateways`
--
ALTER TABLE `payment_gateways`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payment_receipts`
--
ALTER TABLE `payment_receipts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `services`
--
ALTER TABLE `services`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `service_providers`
--
ALTER TABLE `service_providers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `user_roles`
--
ALTER TABLE `user_roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`);

--
-- Constraints for table `contact_requests`
--
ALTER TABLE `contact_requests`
  ADD CONSTRAINT `contact_requests_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `contact_requests_ibfk_2` FOREIGN KEY (`provider_id`) REFERENCES `service_providers` (`id`),
  ADD CONSTRAINT `contact_requests_ibfk_3` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`);

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payments_contact_request` FOREIGN KEY (`contact_request_id`) REFERENCES `contact_requests` (`id`),
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`),
  ADD CONSTRAINT `payments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `payments_ibfk_3` FOREIGN KEY (`provider_id`) REFERENCES `service_providers` (`id`),
  ADD CONSTRAINT `payments_ibfk_4` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`);

--
-- Constraints for table `payment_receipts`
--
ALTER TABLE `payment_receipts`
  ADD CONSTRAINT `payment_receipts_ibfk_1` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
