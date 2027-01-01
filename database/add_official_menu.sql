-- Add the complete official CLIVES Catering menu.
-- Safe to run more than once; existing category/dish names are not duplicated.

USE `clives_catering`;

INSERT IGNORE INTO `food_categories` (`name`, `description`, `display_order`, `is_active`) VALUES
('CHICKEN', 'Signature CLIVES Catering poultry entrees', 1, 1),
('SEAFOOD', 'Fresh seafood entrees for catering events', 2, 1),
('PORK', 'Classic Filipino pork entrees', 3, 1),
('NOODLES', 'Noodle dishes for banquets and celebrations', 4, 1),
('BEEF', 'Hearty beef entrees for catering events', 5, 1),
('VEGETABLES', 'Vegetable and vegetarian-style dishes', 6, 1),
('DESSERTS', 'Sweet desserts and refreshments', 7, 1);

INSERT INTO `food_items` (`category_id`, `name`, `description`, `is_available`)
SELECT c.`category_id`, d.`dish_name`, NULL, 1
FROM `food_categories` c
JOIN (
  SELECT 'Chicken Cordon Bleu' AS `dish_name` UNION ALL
  SELECT 'Chicken Parmesan' UNION ALL
  SELECT 'Buttered Chicken' UNION ALL
  SELECT 'Garlic Chicken' UNION ALL
  SELECT 'Curried Chicken with Sweet or Spicy Chutney' UNION ALL
  SELECT 'Chicken Caldereta' UNION ALL
  SELECT 'Chicken Lollipop' UNION ALL
  SELECT 'Sweet and Sour Chicken Nuggets' UNION ALL
  SELECT 'Honey Lemon Chicken'
) d
WHERE c.`name` = 'CHICKEN'
  AND NOT EXISTS (
    SELECT 1 FROM `food_items` fi
    WHERE fi.`category_id` = c.`category_id` AND fi.`name` = d.`dish_name`
  );

INSERT INTO `food_items` (`category_id`, `name`, `description`, `is_available`)
SELECT c.`category_id`, d.`dish_name`, NULL, 1
FROM `food_categories` c
JOIN (
  SELECT 'Fish Fillet with Pineapple Sauce' AS `dish_name` UNION ALL
  SELECT 'Fish Fillet with Sweet and Sour Sauce' UNION ALL
  SELECT 'Fish Fillet with Cream Sauce' UNION ALL
  SELECT 'Fish Fillet with Black Beans' UNION ALL
  SELECT 'Fish Tempura' UNION ALL
  SELECT 'Breaded Fish Fillet Nuggets' UNION ALL
  SELECT 'Shrimp Tempura' UNION ALL
  SELECT 'Steamed Cream Dory with Spicy Garlic Soy' UNION ALL
  SELECT 'Fish Con Tausi' UNION ALL
  SELECT 'Shrimp with Chili Garlic Sauce'
) d
WHERE c.`name` = 'SEAFOOD'
  AND NOT EXISTS (
    SELECT 1 FROM `food_items` fi
    WHERE fi.`category_id` = c.`category_id` AND fi.`name` = d.`dish_name`
  );

INSERT INTO `food_items` (`category_id`, `name`, `description`, `is_available`)
SELECT c.`category_id`, d.`dish_name`, NULL, 1
FROM `food_categories` c
JOIN (
  SELECT 'Pork Humba' AS `dish_name` UNION ALL
  SELECT 'Pork Steak' UNION ALL
  SELECT 'Pork Afritada' UNION ALL
  SELECT 'Pork Caldereta' UNION ALL
  SELECT 'Spicy Pork Spareribs' UNION ALL
  SELECT 'Pork Embutido' UNION ALL
  SELECT 'Pork Siomai' UNION ALL
  SELECT 'Pork Ball Kebab' UNION ALL
  SELECT 'Sweet and Sour Pork' UNION ALL
  SELECT 'Pork Estofado' UNION ALL
  SELECT 'Pork Kare-Kare'
) d
WHERE c.`name` = 'PORK'
  AND NOT EXISTS (
    SELECT 1 FROM `food_items` fi
    WHERE fi.`category_id` = c.`category_id` AND fi.`name` = d.`dish_name`
  );

INSERT INTO `food_items` (`category_id`, `name`, `description`, `is_available`)
SELECT c.`category_id`, d.`dish_name`, NULL, 1
FROM `food_categories` c
JOIN (
  SELECT 'Sotanghon Guisado Special' AS `dish_name` UNION ALL
  SELECT 'White Garlic Sotanghon' UNION ALL
  SELECT 'Pancit Canton Special' UNION ALL
  SELECT 'Bam-I Special'
) d
WHERE c.`name` = 'NOODLES'
  AND NOT EXISTS (
    SELECT 1 FROM `food_items` fi
    WHERE fi.`category_id` = c.`category_id` AND fi.`name` = d.`dish_name`
  );

INSERT INTO `food_items` (`category_id`, `name`, `description`, `is_available`)
SELECT c.`category_id`, d.`dish_name`, NULL, 1
FROM `food_categories` c
JOIN (
  SELECT 'Beef Moussaka' AS `dish_name` UNION ALL
  SELECT 'Beef Steak' UNION ALL
  SELECT 'Oriental Beef Spareribs' UNION ALL
  SELECT 'Beef Pochero' UNION ALL
  SELECT 'Beef Afritada' UNION ALL
  SELECT 'Beef Canto with Mushroom' UNION ALL
  SELECT 'Beef Steak Classic' UNION ALL
  SELECT 'Beef Steak with Oyster Sauce' UNION ALL
  SELECT 'Beef Kare-Kare' UNION ALL
  SELECT 'Beef Stroganoff'
) d
WHERE c.`name` = 'BEEF'
  AND NOT EXISTS (
    SELECT 1 FROM `food_items` fi
    WHERE fi.`category_id` = c.`category_id` AND fi.`name` = d.`dish_name`
  );

INSERT INTO `food_items` (`category_id`, `name`, `description`, `is_available`)
SELECT c.`category_id`, d.`dish_name`, NULL, 1
FROM `food_categories` c
JOIN (
  SELECT 'Chopsuey Special' AS `dish_name` UNION ALL
  SELECT 'Mixed Vegetables Casserole' UNION ALL
  SELECT 'Picadillo de Mais' UNION ALL
  SELECT 'Vegetable Lumpia' UNION ALL
  SELECT 'Lumpia Shanghai' UNION ALL
  SELECT 'Meat Balls' UNION ALL
  SELECT 'Spring Rolls'
) d
WHERE c.`name` = 'VEGETABLES'
  AND NOT EXISTS (
    SELECT 1 FROM `food_items` fi
    WHERE fi.`category_id` = c.`category_id` AND fi.`name` = d.`dish_name`
  );

INSERT INTO `food_items` (`category_id`, `name`, `description`, `is_available`)
SELECT c.`category_id`, d.`dish_name`, NULL, 1
FROM `food_categories` c
JOIN (
  SELECT 'Sago with Gulaman Delight' AS `dish_name` UNION ALL
  SELECT 'Buko Fruit Salad' UNION ALL
  SELECT 'Macaroni Fruit Salad' UNION ALL
  SELECT 'Fresh Fruits' UNION ALL
  SELECT 'Buko Pandan with Mango' UNION ALL
  SELECT 'Buko Pandan with Tapioca' UNION ALL
  SELECT 'Sago with Mango Delight'
) d
WHERE c.`name` = 'DESSERTS'
  AND NOT EXISTS (
    SELECT 1 FROM `food_items` fi
    WHERE fi.`category_id` = c.`category_id` AND fi.`name` = d.`dish_name`
  );
