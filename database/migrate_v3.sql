-- Migration script for v3 (Multi-step booking wizard, 7 categories, Package A/B, additional_viands)
USE `clives_catering`;

ALTER TABLE `bookings`
  ADD COLUMN `additional_viands` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `package_id`;

INSERT IGNORE INTO `food_categories` (`category_id`, `name`, `description`, `display_order`, `is_active`) VALUES
(1, 'CHICKEN', 'Signature CLIVES Catering poultry entrees', 1, 1),
(2, 'SEAFOOD', 'Fresh seafood specialties prepared for banquets', 2, 1),
(3, 'PORK', 'Savory pork classics for all occasions', 3, 1),
(4, 'NOODLES', 'Traditional Filipino and banquet noodle dishes', 4, 1),
(5, 'BEEF', 'Tender slow-cooked and roasted beef entrees', 5, 1),
(6, 'VEGETABLES', 'Fresh garden vegetable dishes and sides', 6, 1),
(7, 'DESSERTS', 'Sweet endings and classic Filipino desserts', 7, 1);

INSERT IGNORE INTO `catering_packages` (`name`, `description`, `min_guests`, `price_per_head`, `max_dishes`, `is_active`) VALUES
('Package A', 'Standard Catering Package (includes rice, drinks, and up to 4 main viands).', 30, 380.00, 4, 1),
('Package B', 'Executive Catering Package (includes rice, drinks, dessert, and up to 6 main viands).', 50, 480.00, 6, 1);
