-- CLIVES Catering Management System
-- MySQL 8.0+ Database Schema (v2 - Admin Dashboard, Bookings & Payments)
-- Established 2002 | "A Creative Catering"

CREATE DATABASE IF NOT EXISTS `clives_catering`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `clives_catering`;

-- ---------------------------------------------------------------------------
-- 1. Administrators Table (Admin-Only Authentication)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `user_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `contact_number` VARCHAR(30) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('ADMIN') NOT NULL DEFAULT 'ADMIN',
  `account_status` ENUM('ACTIVE', 'INACTIVE', 'SUSPENDED') NOT NULL DEFAULT 'ACTIVE',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_status` (`account_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 2. Password Resets Table
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `password_resets` (
  `reset_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `token_hash` CHAR(64) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used_at` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`reset_id`),
  UNIQUE KEY `uq_password_resets_token_hash` (`token_hash`),
  KEY `idx_password_resets_user_expires` (`user_id`, `expires_at`),
  CONSTRAINT `fk_password_resets_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 3. Remember Me Tokens Table
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `remember_tokens` (
  `token_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `selector` CHAR(24) NOT NULL,
  `validator_hash` CHAR(64) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`token_id`),
  UNIQUE KEY `uq_remember_tokens_selector` (`selector`),
  KEY `idx_remember_tokens_user` (`user_id`),
  KEY `idx_remember_tokens_expires` (`expires_at`),
  CONSTRAINT `fk_remember_tokens_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 4. Food Categories Table
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `food_categories` (
  `category_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(80) NOT NULL,
  `description` VARCHAR(255) NULL DEFAULT NULL,
  `display_order` INT UNSIGNED NOT NULL DEFAULT 1,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `uq_food_categories_name` (`name`),
  KEY `idx_food_categories_order` (`display_order`, `is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 5. Food Items Table (Official CLIVES Menu)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `food_items` (
  `item_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(140) NOT NULL,
  `description` VARCHAR(255) NULL DEFAULT NULL,
  `is_available` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`item_id`),
  UNIQUE KEY `uq_food_items_cat_name` (`category_id`, `name`),
  KEY `idx_food_items_category` (`category_id`, `is_available`),
  CONSTRAINT `fk_food_items_category`
    FOREIGN KEY (`category_id`) REFERENCES `food_categories` (`category_id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 6. Catering Packages Table
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `catering_packages` (
  `package_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `description` VARCHAR(255) NOT NULL,
  `min_guests` INT UNSIGNED NOT NULL DEFAULT 30,
  `price_per_head` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `max_dishes` INT UNSIGNED NOT NULL DEFAULT 4,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`package_id`),
  UNIQUE KEY `uq_catering_packages_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 7. Client Bookings Table (Government & Non-Government)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `bookings` (
  `booking_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_code` VARCHAR(24) NOT NULL,
  `client_classification` ENUM('GOVERNMENT', 'NON_GOVERNMENT') NOT NULL,
  `government_department` VARCHAR(60) NULL DEFAULT NULL,
  `government_office_other` VARCHAR(150) NULL DEFAULT NULL,
  `event_type` VARCHAR(80) NULL DEFAULT NULL,
  `event_description_other` VARCHAR(255) NULL DEFAULT NULL,
  `client_full_name` VARCHAR(120) NOT NULL,
  `contact_number` VARCHAR(30) NOT NULL,
  `gmail_address` VARCHAR(190) NOT NULL,
  `event_date` DATE NOT NULL,
  `event_time` VARCHAR(30) NOT NULL,
  `event_venue` VARCHAR(255) NOT NULL,
  `guest_count` INT UNSIGNED NOT NULL,
  `package_id` INT UNSIGNED NULL DEFAULT NULL,
  `additional_viands` INT UNSIGNED NOT NULL DEFAULT 0,
  `total_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `amount_paid` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `payment_status` ENUM('UNPAID', 'PARTIALLY_PAID', 'FULLY_PAID') NOT NULL DEFAULT 'UNPAID',
  `special_requests` TEXT NULL DEFAULT NULL,
  `booking_status` ENUM('PENDING', 'APPROVED', 'REJECTED', 'COMPLETED', 'CANCELLED') NOT NULL DEFAULT 'PENDING',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`booking_id`),
  UNIQUE KEY `uq_bookings_code` (`booking_code`),
  KEY `idx_bookings_status` (`booking_status`),
  KEY `idx_bookings_payment_status` (`payment_status`),
  KEY `idx_bookings_event_date` (`event_date`),
  KEY `idx_bookings_classification` (`client_classification`),
  CONSTRAINT `fk_bookings_package`
    FOREIGN KEY (`package_id`) REFERENCES `catering_packages` (`package_id`)
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 8. Booking Selected Dishes Table
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `booking_items` (
  `booking_item_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id` INT UNSIGNED NOT NULL,
  `item_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`booking_item_id`),
  UNIQUE KEY `uq_booking_item_pair` (`booking_id`, `item_id`),
  CONSTRAINT `fk_booking_items_booking`
    FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`)
    ON DELETE CASCADE,
  CONSTRAINT `fk_booking_items_item`
    FOREIGN KEY (`item_id`) REFERENCES `food_items` (`item_id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 9. Payments Table
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `payments` (
  `payment_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id` INT UNSIGNED NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `payment_method` VARCHAR(60) NOT NULL DEFAULT 'Cash',
  `reference_no` VARCHAR(100) NULL DEFAULT NULL,
  `notes` VARCHAR(255) NULL DEFAULT NULL,
  `recorded_by` INT UNSIGNED NULL DEFAULT NULL,
  `paid_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`payment_id`),
  KEY `idx_payments_booking` (`booking_id`),
  CONSTRAINT `fk_payments_booking`
    FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`)
    ON DELETE CASCADE,
  CONSTRAINT `fk_payments_admin`
    FOREIGN KEY (`recorded_by`) REFERENCES `users` (`user_id`)
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Seed Official CLIVES 7 Food Categories & Packages (Package A / Package B)
-- ---------------------------------------------------------------------------
INSERT IGNORE INTO `food_categories` (`category_id`, `name`, `description`, `display_order`, `is_active`) VALUES
(1, 'CHICKEN', 'Signature CLIVES Catering poultry entrees', 1, 1),
(2, 'SEAFOOD', 'Fresh seafood specialties prepared for banquets', 2, 1),
(3, 'PORK', 'Savory pork classics for all occasions', 3, 1),
(4, 'NOODLES', 'Traditional Filipino and banquet noodle dishes', 4, 1),
(5, 'BEEF', 'Tender slow-cooked and roasted beef entrees', 5, 1),
(6, 'VEGETABLES', 'Fresh garden vegetable dishes and sides', 6, 1),
(7, 'DESSERTS', 'Sweet endings and classic Filipino desserts', 7, 1);

INSERT IGNORE INTO `food_items` (`category_id`, `name`, `description`, `is_available`) VALUES
(1, 'Chicken Cordon Bleu', 'Breaded chicken breast stuffed with ham and cheese.', 1),
(1, 'Chicken Parmesan', 'Crispy chicken fillet topped with rich tomato sauce and melted cheese.', 1),
(1, 'Buttered Chicken', 'Tender chicken glazed in savory garlic butter.', 1),
(1, 'Garlic Chicken', 'Golden pan-roasted chicken infused with aromatic garlic.', 1),
(1, 'Curried Chicken with Sweet or Spicy Chutney', 'Slow-simmered chicken curry paired with house chutney.', 1),
(1, 'Chicken Caldereta', 'Classic Filipino-style tomato stewed chicken with vegetables.', 1),
(1, 'Chicken Lollipop', 'Crispy seasoned drumettes ideal for banquets and parties.', 1),
(2, 'Sweet and Sour Fish Fillet', 'Crispy fish fillet tossed in tangy sweet and sour glaze.', 1),
(2, 'Fish Fillet with Tartar Sauce', 'Golden breaded fish fillet served with creamy tartar dip.', 1),
(2, 'Buttered Garlic Shrimp', 'Succulent shrimp sauteed in rich garlic butter.', 1),
(3, 'Pork Humba', 'Braised pork belly simmered in soy, vinegar, and spices.', 1),
(3, 'Sweet and Sour Pork', 'Crispy pork chunks in classic pineapple sweet and sour sauce.', 1),
(3, 'Pork Menudo', 'Traditional pork stew with liver, potatoes, and bell peppers.', 1),
(4, 'Pancit Bam-I', 'Cebuano-style stir-fried canton and sotanghon noodles.', 1),
(4, 'Pancit Guisado', 'Classic stir-fried noodles with vegetables and meat.', 1),
(4, 'Baked Macaroni', 'Creamy meat-sauce macaroni topped with melted cheese.', 1),
(5, 'Beef Caldereta', 'Tender beef chunks slow-cooked in rich tomato peanut sauce.', 1),
(5, 'Beef with Broccoli', 'Sliced beef stir-fried with crisp broccoli florets.', 1),
(5, 'Roast Beef with Mushroom Sauce', 'Oven-roasted beef slices in savory mushroom gravy.', 1),
(6, 'Chopsuey', 'Assorted crisp vegetables sauteed in light savory sauce.', 1),
(6, 'Buttered Mixed Vegetables', 'Sweet corn, carrots, and green peas tossed in butter.', 1),
(7, 'Buko Pandan', 'Chilled young coconut and pandan jelly in sweet cream.', 1),
(7, 'Mango Float', 'Layered graham, whipped cream, and ripe Philippine mangoes.', 1),
(7, 'Leche Flan', 'Rich, silky caramel custard.', 1);

INSERT IGNORE INTO `catering_packages` (`package_id`, `name`, `description`, `min_guests`, `price_per_head`, `max_dishes`, `is_active`) VALUES
(1, 'Package A', 'Standard Catering Package (includes rice, drinks, and up to 4 main viands).', 30, 380.00, 4, 1),
(2, 'Package B', 'Executive Catering Package (includes rice, drinks, dessert, and up to 6 main viands).', 50, 480.00, 6, 1);

-- ---------------------------------------------------------------------------
-- 10. App Sessions Table (Serverless / Vercel Session Persistence)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `app_sessions` (
  `session_id` VARCHAR(128) NOT NULL,
  `payload` MEDIUMTEXT NOT NULL,
  `expires_at` DATETIME NOT NULL,
  PRIMARY KEY (`session_id`),
  KEY `idx_app_sessions_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
