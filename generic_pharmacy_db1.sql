-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 15, 2026 at 03:10 PM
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
-- Database: `generic_pharmacy_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `description`, `created_at`, `updated_at`) VALUES
(1, 'Pain relief', 'Analgesics and fever relief products', '2026-11-13 10:56:37', '2026-11-13 10:56:37'),
(2, 'Antibiotics', 'Prescription antibacterial medicines', '2026-11-13 10:56:37', '2026-11-13 10:56:37'),
(3, 'Vitamins', 'Vitamins and nutritional supplements', '2026-11-13 10:56:37', '2026-11-13 10:56:37'),
(4, 'First aid', 'Basic first aid and wound care products', '2026-11-13 10:56:37', '2026-11-13 10:56:37');

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `full_name` varchar(160) NOT NULL,
  `phone` varchar(40) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `customers`
--

INSERT INTO `customers` (`id`, `full_name`, `phone`, `created_at`) VALUES
(1, 'ghelo', '095151415105', '2026-11-15 14:05:23'),
(2, 'ghelo', '095151415105', '2026-11-15 14:07:03');

-- --------------------------------------------------------

--
-- Table structure for table `medicines`
--

CREATE TABLE `medicines` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `category_id` bigint(20) UNSIGNED NOT NULL,
  `medicine_name` varchar(160) NOT NULL,
  `generic_name` varchar(160) NOT NULL,
  `brand_name` varchar(160) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `dosage_strength` varchar(100) DEFAULT NULL,
  `unit` varchar(40) NOT NULL DEFAULT 'tablet',
  `purchase_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `selling_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `reorder_level` int(10) UNSIGNED NOT NULL DEFAULT 10,
  `requires_prescription` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `medicines`
--

INSERT INTO `medicines` (`id`, `category_id`, `medicine_name`, `generic_name`, `brand_name`, `description`, `dosage_strength`, `unit`, `purchase_price`, `selling_price`, `reorder_level`, `requires_prescription`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 'Paracetamol 500 mg', 'Paracetamol', 'Generic', 'For pain and fever relief.', '500 mg', 'tablet', 0.85, 1.50, 50, 0, 1, '2026-11-13 10:56:37', '2026-11-13 10:56:37'),
(2, 1, 'Ibuprofen 200 mg', 'Ibuprofen', 'Generic', 'Non-steroidal anti-inflammatory medicine.', '200 mg', 'tablet', 1.20, 2.50, 30, 0, 1, '2026-11-13 10:56:37', '2026-11-13 10:56:37'),
(3, 2, 'Amoxicillin 500 mg', 'Amoxicillin', 'Generic', 'Antibiotic. Dispense only after pharmacist verification.', '500 mg', 'capsule', 3.80, 6.00, 25, 1, 1, '2026-11-13 10:56:37', '2026-11-13 10:56:37'),
(4, 3, 'Vitamin C 500 mg', 'Ascorbic acid', 'Generic', 'Vitamin C supplement.', '500 mg', 'tablet', 1.00, 2.00, 40, 0, 1, '2026-11-13 10:56:37', '2026-11-13 10:56:37'),
(5, 3, 'Multivitamin', 'Multivitamins', 'Generic', 'Daily multivitamin supplement.', 'standard', 'tablet', 2.60, 4.00, 25, 0, 1, '2026-11-13 10:56:37', '2026-11-13 10:56:37'),
(6, 4, 'Povidone-Iodine 10%', 'Povidone-iodine', 'Generic', 'Topical antiseptic solution.', '10%', 'bottle', 42.00, 60.00, 8, 0, 1, '2026-11-13 10:56:37', '2026-11-13 10:56:37');

-- --------------------------------------------------------

--
-- Table structure for table `medicine_batches`
--

CREATE TABLE `medicine_batches` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `medicine_id` bigint(20) UNSIGNED NOT NULL,
  `batch_number` varchar(100) NOT NULL,
  `expiration_date` date NOT NULL,
  `purchase_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `quantity` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `medicine_batches`
--

INSERT INTO `medicine_batches` (`id`, `medicine_id`, `batch_number`, `expiration_date`, `purchase_price`, `quantity`, `created_at`, `updated_at`) VALUES
(1, 1, 'PAR-2604-A', '2026-12-03', 0.85, 24, '2026-11-13 10:56:37', '2026-11-13 10:56:37'),
(2, 1, 'PAR-2606-B', '2027-09-09', 0.90, 120, '2026-11-13 10:56:37', '2026-11-13 10:56:37'),
(3, 2, 'IBU-2603-A', '2027-07-21', 1.20, 55, '2026-11-13 10:56:37', '2026-11-13 10:56:37'),
(4, 3, 'AMX-2605-A', '2027-12-18', 3.80, 40, '2026-11-13 10:56:37', '2026-11-13 10:56:37'),
(5, 4, 'VTC-2601-A', '2027-06-21', 1.00, 80, '2026-11-13 10:56:37', '2026-11-13 10:56:37'),
(6, 5, 'MVT-2602-A', '2028-03-27', 2.60, 37, '2026-11-13 10:56:37', '2026-11-15 14:07:03'),
(7, 6, 'PVI-2601-A', '2027-10-29', 42.00, 12, '2026-11-13 10:56:37', '2026-11-13 10:56:37');

-- --------------------------------------------------------

--
-- Table structure for table `prescriptions`
--

CREATE TABLE `prescriptions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `customer_id` bigint(20) UNSIGNED DEFAULT NULL,
  `customer_name` varchar(160) NOT NULL,
  `prescribing_doctor` varchar(160) NOT NULL,
  `prescription_date` date NOT NULL,
  `status` enum('pending','verified','rejected') NOT NULL DEFAULT 'pending',
  `verified_by` bigint(20) UNSIGNED DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `additional_notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `prescriptions`
--

INSERT INTO `prescriptions` (`id`, `customer_id`, `customer_name`, `prescribing_doctor`, `prescription_date`, `status`, `verified_by`, `verified_at`, `additional_notes`, `created_at`, `updated_at`) VALUES
(1, 1, 'ghelo', 'Dr. John', '2026-11-15', 'pending', NULL, NULL, NULL, '2026-11-15 14:05:23', '2026-11-15 14:05:23');

-- --------------------------------------------------------

--
-- Table structure for table `prescription_items`
--

CREATE TABLE `prescription_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `prescription_id` bigint(20) UNSIGNED NOT NULL,
  `medicine_id` bigint(20) UNSIGNED NOT NULL,
  `dosage_instructions` varchar(255) NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL,
  `dispensed_quantity` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `prescription_items`
--

INSERT INTO `prescription_items` (`id`, `prescription_id`, `medicine_id`, `dosage_instructions`, `quantity`, `dispensed_quantity`, `created_at`) VALUES
(1, 1, 5, '5ml', 2, 0, '2026-11-15 14:05:23');

-- --------------------------------------------------------

--
-- Table structure for table `sales`
--

CREATE TABLE `sales` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `transaction_no` varchar(40) NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `customer_id` bigint(20) UNSIGNED DEFAULT NULL,
  `prescription_id` bigint(20) UNSIGNED DEFAULT NULL,
  `total_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `amount_paid` decimal(12,2) NOT NULL DEFAULT 0.00,
  `change_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `payment_method` enum('cash','card','digital') NOT NULL DEFAULT 'cash',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sales`
--

INSERT INTO `sales` (`id`, `transaction_no`, `user_id`, `customer_id`, `prescription_id`, `total_amount`, `amount_paid`, `change_amount`, `payment_method`, `created_at`) VALUES
(1, 'GPH-261115-150703-E32A', 2, 2, NULL, 4.00, 4.00, 0.00, 'cash', '2026-11-15 22:07:03');

-- --------------------------------------------------------

--
-- Table structure for table `sale_items`
--

CREATE TABLE `sale_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `sale_id` bigint(20) UNSIGNED NOT NULL,
  `medicine_id` bigint(20) UNSIGNED NOT NULL,
  `batch_id` bigint(20) UNSIGNED NOT NULL,
  `prescription_item_id` bigint(20) UNSIGNED DEFAULT NULL,
  `quantity` int(10) UNSIGNED NOT NULL,
  `unit_price` decimal(12,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sale_items`
--

INSERT INTO `sale_items` (`id`, `sale_id`, `medicine_id`, `batch_id`, `prescription_item_id`, `quantity`, `unit_price`, `subtotal`, `created_at`) VALUES
(1, 1, 5, 6, NULL, 1, 4.00, 4.00, '2026-11-15 14:07:03');

-- --------------------------------------------------------

--
-- Table structure for table `stock_movements`
--

CREATE TABLE `stock_movements` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `medicine_id` bigint(20) UNSIGNED NOT NULL,
  `batch_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `sale_id` bigint(20) UNSIGNED DEFAULT NULL,
  `movement_type` enum('IN','SALE','ADJUSTMENT','EXPIRED','REMOVED') NOT NULL,
  `quantity_change` int(11) NOT NULL,
  `reason` varchar(500) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `stock_movements`
--

INSERT INTO `stock_movements` (`id`, `medicine_id`, `batch_id`, `user_id`, `sale_id`, `movement_type`, `quantity_change`, `reason`, `created_at`) VALUES
(1, 5, 6, 2, 1, 'SALE', -1, 'Sale GPH-261115-150703-E32A', '2026-11-15 22:07:03');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `username` varchar(80) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(160) NOT NULL,
  `role` enum('admin','pharmacist','cashier') NOT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password_hash`, `full_name`, `role`, `must_change_password`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'john1234', 'admin123', 'John Gudia', 'admin', 0, 1, '2026-11-13 11:01:06', '2026-11-13 11:02:41'),
(2, 'john25', '$2y$10$jCzk.LIfaPL5z30SoeeFA.ISEkr7XN05tTgFi7MyihuIXXt9oWpH6', 'John 25', 'cashier', 0, 1, '2026-11-15 12:57:23', '2026-11-15 13:10:49');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_customers_name` (`full_name`),
  ADD KEY `idx_customers_phone` (`phone`);

--
-- Indexes for table `medicines`
--
ALTER TABLE `medicines`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_medicines_name` (`medicine_name`),
  ADD KEY `idx_medicines_generic_name` (`generic_name`),
  ADD KEY `idx_medicines_category_active` (`category_id`,`is_active`);

--
-- Indexes for table `medicine_batches`
--
ALTER TABLE `medicine_batches`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_batch_medicine_number` (`medicine_id`,`batch_number`),
  ADD KEY `idx_batches_expiration_quantity` (`expiration_date`,`quantity`),
  ADD KEY `idx_batches_medicine_stock` (`medicine_id`,`quantity`);

--
-- Indexes for table `prescriptions`
--
ALTER TABLE `prescriptions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_prescriptions_customer` (`customer_id`),
  ADD KEY `fk_prescriptions_verifier` (`verified_by`),
  ADD KEY `idx_prescriptions_status_date` (`status`,`prescription_date`),
  ADD KEY `idx_prescriptions_customer_name` (`customer_name`);

--
-- Indexes for table `prescription_items`
--
ALTER TABLE `prescription_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_prescription_items_prescription` (`prescription_id`),
  ADD KEY `idx_prescription_items_medicine` (`medicine_id`,`prescription_id`);

--
-- Indexes for table `sales`
--
ALTER TABLE `sales`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `transaction_no` (`transaction_no`),
  ADD KEY `fk_sales_prescription` (`prescription_id`),
  ADD KEY `idx_sales_created_at` (`created_at`),
  ADD KEY `idx_sales_user_date` (`user_id`,`created_at`),
  ADD KEY `idx_sales_customer` (`customer_id`);

--
-- Indexes for table `sale_items`
--
ALTER TABLE `sale_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_sale_items_batch` (`batch_id`),
  ADD KEY `idx_sale_items_sale` (`sale_id`),
  ADD KEY `idx_sale_items_medicine` (`medicine_id`),
  ADD KEY `idx_sale_items_prescription` (`prescription_item_id`);

--
-- Indexes for table `stock_movements`
--
ALTER TABLE `stock_movements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_movements_batch` (`batch_id`),
  ADD KEY `fk_movements_user` (`user_id`),
  ADD KEY `idx_movements_medicine_date` (`medicine_id`,`created_at`),
  ADD KEY `idx_movements_type_date` (`movement_type`,`created_at`),
  ADD KEY `idx_movements_sale` (`sale_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `idx_users_role_active` (`role`,`is_active`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `medicines`
--
ALTER TABLE `medicines`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `medicine_batches`
--
ALTER TABLE `medicine_batches`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `prescriptions`
--
ALTER TABLE `prescriptions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `prescription_items`
--
ALTER TABLE `prescription_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `sales`
--
ALTER TABLE `sales`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `sale_items`
--
ALTER TABLE `sale_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `stock_movements`
--
ALTER TABLE `stock_movements`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `medicines`
--
ALTER TABLE `medicines`
  ADD CONSTRAINT `fk_medicines_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `medicine_batches`
--
ALTER TABLE `medicine_batches`
  ADD CONSTRAINT `fk_batches_medicine` FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `prescriptions`
--
ALTER TABLE `prescriptions`
  ADD CONSTRAINT `fk_prescriptions_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_prescriptions_verifier` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `prescription_items`
--
ALTER TABLE `prescription_items`
  ADD CONSTRAINT `fk_prescription_items_medicine` FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_prescription_items_prescription` FOREIGN KEY (`prescription_id`) REFERENCES `prescriptions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `sales`
--
ALTER TABLE `sales`
  ADD CONSTRAINT `fk_sales_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_sales_prescription` FOREIGN KEY (`prescription_id`) REFERENCES `prescriptions` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_sales_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `sale_items`
--
ALTER TABLE `sale_items`
  ADD CONSTRAINT `fk_sale_items_batch` FOREIGN KEY (`batch_id`) REFERENCES `medicine_batches` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_sale_items_medicine` FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_sale_items_prescription_item` FOREIGN KEY (`prescription_item_id`) REFERENCES `prescription_items` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_sale_items_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `stock_movements`
--
ALTER TABLE `stock_movements`
  ADD CONSTRAINT `fk_movements_batch` FOREIGN KEY (`batch_id`) REFERENCES `medicine_batches` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_movements_medicine` FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_movements_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_movements_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
