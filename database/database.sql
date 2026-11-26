-- Generic Pharmacy Sales and Inventory Management System
-- Import this file into MySQL/MariaDB before opening the application.
CREATE DATABASE IF NOT EXISTS generic_pharmacy_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE generic_pharmacy_db;

CREATE TABLE users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(80) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  full_name VARCHAR(160) NOT NULL,
  role ENUM('admin','pharmacist','cashier') NOT NULL,
  must_change_password TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_users_role_active (role, is_active)
) ENGINE=InnoDB;

INSERT INTO users (username,password_hash,full_name,role,must_change_password,is_active) VALUES ('john25','$2y$10$FCvBGD5E9cZ/9xOj/yCJxuGSud7GRi.Kcz3pWcQ1i6fTzwHcEg1tm','John 25','cashier',1,1);

CREATE TABLE categories (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  description VARCHAR(500) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE medicines (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id BIGINT UNSIGNED NOT NULL,
  medicine_name VARCHAR(160) NOT NULL,
  generic_name VARCHAR(160) NOT NULL,
  brand_name VARCHAR(160) NULL,
  description TEXT NULL,
  dosage_strength VARCHAR(100) NULL,
  unit VARCHAR(40) NOT NULL DEFAULT 'tablet',
  purchase_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  selling_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  reorder_level INT UNSIGNED NOT NULL DEFAULT 10,
  requires_prescription TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_medicines_category FOREIGN KEY (category_id) REFERENCES categories(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX idx_medicines_name (medicine_name),
  INDEX idx_medicines_generic_name (generic_name),
  INDEX idx_medicines_category_active (category_id, is_active)
) ENGINE=InnoDB;

CREATE TABLE medicine_batches (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  medicine_id BIGINT UNSIGNED NOT NULL,
  batch_number VARCHAR(100) NOT NULL,
  expiration_date DATE NOT NULL,
  purchase_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  quantity INT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_batches_medicine FOREIGN KEY (medicine_id) REFERENCES medicines(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  UNIQUE KEY uq_batch_medicine_number (medicine_id, batch_number),
  INDEX idx_batches_expiration_quantity (expiration_date, quantity),
  INDEX idx_batches_medicine_stock (medicine_id, quantity)
) ENGINE=InnoDB;

CREATE TABLE customers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(160) NOT NULL,
  phone VARCHAR(40) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_customers_name (full_name),
  INDEX idx_customers_phone (phone)
) ENGINE=InnoDB;

CREATE TABLE prescriptions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id BIGINT UNSIGNED NULL,
  customer_name VARCHAR(160) NOT NULL,
  prescribing_doctor VARCHAR(160) NOT NULL,
  prescription_date DATE NOT NULL,
  status ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
  verified_by BIGINT UNSIGNED NULL,
  verified_at DATETIME NULL,
  additional_notes TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_prescriptions_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_prescriptions_verifier FOREIGN KEY (verified_by) REFERENCES users(id) ON UPDATE CASCADE ON DELETE SET NULL,
  INDEX idx_prescriptions_status_date (status, prescription_date),
  INDEX idx_prescriptions_customer_name (customer_name)
) ENGINE=InnoDB;

CREATE TABLE prescription_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  prescription_id BIGINT UNSIGNED NOT NULL,
  medicine_id BIGINT UNSIGNED NOT NULL,
  dosage_instructions VARCHAR(255) NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  dispensed_quantity INT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_prescription_items_prescription FOREIGN KEY (prescription_id) REFERENCES prescriptions(id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_prescription_items_medicine FOREIGN KEY (medicine_id) REFERENCES medicines(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX idx_prescription_items_medicine (medicine_id, prescription_id)
) ENGINE=InnoDB;

CREATE TABLE sales (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  transaction_no VARCHAR(40) NOT NULL UNIQUE,
  user_id BIGINT UNSIGNED NOT NULL,
  customer_id BIGINT UNSIGNED NULL,
  prescription_id BIGINT UNSIGNED NULL,
  total_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  amount_paid DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  change_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  payment_method ENUM('cash','card','digital') NOT NULL DEFAULT 'cash',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_sales_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_sales_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_sales_prescription FOREIGN KEY (prescription_id) REFERENCES prescriptions(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX idx_sales_created_at (created_at),
  INDEX idx_sales_user_date (user_id, created_at),
  INDEX idx_sales_customer (customer_id)
) ENGINE=InnoDB;

CREATE TABLE sale_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sale_id BIGINT UNSIGNED NOT NULL,
  medicine_id BIGINT UNSIGNED NOT NULL,
  batch_id BIGINT UNSIGNED NOT NULL,
  prescription_item_id BIGINT UNSIGNED NULL,
  quantity INT UNSIGNED NOT NULL,
  unit_price DECIMAL(12,2) NOT NULL,
  subtotal DECIMAL(12,2) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_sale_items_sale FOREIGN KEY (sale_id) REFERENCES sales(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_sale_items_medicine FOREIGN KEY (medicine_id) REFERENCES medicines(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_sale_items_batch FOREIGN KEY (batch_id) REFERENCES medicine_batches(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_sale_items_prescription_item FOREIGN KEY (prescription_item_id) REFERENCES prescription_items(id) ON UPDATE CASCADE ON DELETE SET NULL,
  INDEX idx_sale_items_sale (sale_id),
  INDEX idx_sale_items_medicine (medicine_id),
  INDEX idx_sale_items_prescription (prescription_item_id)
) ENGINE=InnoDB;

CREATE TABLE stock_movements (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  medicine_id BIGINT UNSIGNED NOT NULL,
  batch_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  sale_id BIGINT UNSIGNED NULL,
  movement_type ENUM('IN','SALE','ADJUSTMENT','EXPIRED','REMOVED') NOT NULL,
  quantity_change INT NOT NULL,
  reason VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_movements_medicine FOREIGN KEY (medicine_id) REFERENCES medicines(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_movements_batch FOREIGN KEY (batch_id) REFERENCES medicine_batches(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_movements_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_movements_sale FOREIGN KEY (sale_id) REFERENCES sales(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX idx_movements_medicine_date (medicine_id, created_at),
  INDEX idx_movements_type_date (movement_type, created_at),
  INDEX idx_movements_sale (sale_id)
) ENGINE=InnoDB;

INSERT INTO categories (name, description) VALUES
  ('Pain relief', 'Analgesics and fever relief products'),
  ('Antibiotics', 'Prescription antibacterial medicines'),
  ('Vitamins', 'Vitamins and nutritional supplements'),
  ('First aid', 'Basic first aid and wound care products');

INSERT INTO medicines (category_id, medicine_name, generic_name, brand_name, description, dosage_strength, unit, purchase_price, selling_price, reorder_level, requires_prescription) VALUES
  (1, 'Paracetamol 500 mg', 'Paracetamol', 'Generic', 'For pain and fever relief.', '500 mg', 'tablet', 0.85, 1.50, 50, 0),
  (1, 'Ibuprofen 200 mg', 'Ibuprofen', 'Generic', 'Non-steroidal anti-inflammatory medicine.', '200 mg', 'tablet', 1.20, 2.50, 30, 0),
  (2, 'Amoxicillin 500 mg', 'Amoxicillin', 'Generic', 'Antibiotic. Dispense only after pharmacist verification.', '500 mg', 'capsule', 3.80, 6.00, 25, 1),
  (3, 'Vitamin C 500 mg', 'Ascorbic acid', 'Generic', 'Vitamin C supplement.', '500 mg', 'tablet', 1.00, 2.00, 40, 0),
  (3, 'Multivitamin', 'Multivitamins', 'Generic', 'Daily multivitamin supplement.', 'standard', 'tablet', 2.60, 4.00, 25, 0),
  (4, 'Povidone-Iodine 10%', 'Povidone-iodine', 'Generic', 'Topical antiseptic solution.', '10%', 'bottle', 42.00, 60.00, 8, 0);

INSERT INTO medicine_batches (medicine_id, batch_number, expiration_date, purchase_price, quantity) VALUES
  (1, 'PAR-2604-A', DATE_ADD(CURDATE(), INTERVAL 20 DAY), 0.85, 24),
  (1, 'PAR-2606-B', DATE_ADD(CURDATE(), INTERVAL 300 DAY), 0.90, 120),
  (2, 'IBU-2603-A', DATE_ADD(CURDATE(), INTERVAL 250 DAY), 1.20, 55),
  (3, 'AMX-2605-A', DATE_ADD(CURDATE(), INTERVAL 400 DAY), 3.80, 40),
  (4, 'VTC-2601-A', DATE_ADD(CURDATE(), INTERVAL 220 DAY), 1.00, 80),
  (5, 'MVT-2602-A', DATE_ADD(CURDATE(), INTERVAL 500 DAY), 2.60, 38),
  (6, 'PVI-2601-A', DATE_ADD(CURDATE(), INTERVAL 350 DAY), 42.00, 12);

-- An administrator is securely seeded by the PHP application on first use when users is empty.
-- This allows PHP password_hash() to create the stored hash instead of including a fixed hash here.
