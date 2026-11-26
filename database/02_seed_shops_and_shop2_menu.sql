-- C.O.S.T. initial records.
-- Seeds both shop records, but only Shop #2 menu records for the first
-- implementation milestone. Shop #1 menu integration remains a later phase.
-- Import after 01_schema.sql. INSERT IGNORE avoids overwriting later edits.

USE cost_db;

INSERT IGNORE INTO shops (shop_id, shop_code, shop_name, description, is_open)
VALUES
  (1, 'STALL-1', 'Canteen 1', 'QCU canteen shop 1.', 0),
  (2, 'STALL-2', 'Canteen 2', 'QCU canteen shop 2.', 0);

-- Categories use the labels printed in MENU - QCUCOST .pdf for Canteen 2.
INSERT IGNORE INTO categories (shop_id, category_name, display_order)
SELECT s.shop_id, seed.category_name, seed.display_order
FROM shops AS s
JOIN (
  SELECT 'Budget Rice Meal (All with rice)' AS category_name, 1 AS display_order
  UNION ALL SELECT 'Pancit Canton', 2
  UNION ALL SELECT 'All ₱25', 3
) AS seed
WHERE s.shop_code = 'STALL-2';

-- The menu document gives item names and prices, but does not give stock
-- quantities or today's availability. Therefore every seeded item starts
-- with stock = 0 and is_available_today = 0 until the seller configures it.
INSERT IGNORE INTO shop_items
  (shop_id, category_id, item_name, description, price, stock, is_available_today, image_path, is_active)
SELECT s.shop_id, c.category_id, seed.item_name, NULL, seed.price, 0, 0, NULL, 1
FROM shops AS s
JOIN (
  SELECT 'Budget Rice Meal (All with rice)' AS category_name, 'Fried Egg' AS item_name, 25.00 AS price
  UNION ALL SELECT 'Budget Rice Meal (All with rice)', 'Burger Steak', 25.00
  UNION ALL SELECT 'Budget Rice Meal (All with rice)', 'Ham', 25.00
  UNION ALL SELECT 'Budget Rice Meal (All with rice)', 'Half Footlong', 25.00
  UNION ALL SELECT 'Budget Rice Meal (All with rice)', 'Bossing Hotdog', 30.00
  UNION ALL SELECT 'Budget Rice Meal (All with rice)', 'Chicken Franks', 35.00
  UNION ALL SELECT 'Budget Rice Meal (All with rice)', 'Pork Siomai', 35.00
  UNION ALL SELECT 'Pancit Canton', 'Kasalo (Yung nabibili sa tindahan)', 35.00
  UNION ALL SELECT 'Pancit Canton', 'Yakisoba', 25.00
  UNION ALL SELECT 'Pancit Canton', 'Cup Noodles', 40.00
  UNION ALL SELECT 'All ₱25', 'Carbonara', 25.00
  UNION ALL SELECT 'All ₱25', 'Macaroni', 25.00
  UNION ALL SELECT 'All ₱25', 'Palabok', 25.00
  UNION ALL SELECT 'All ₱25', 'Pansit', 25.00
) AS seed
  ON 1 = 1
JOIN categories AS c
  ON c.shop_id = s.shop_id
 AND c.category_name = seed.category_name
WHERE s.shop_code = 'STALL-2'
  AND NOT EXISTS (
    SELECT 1
    FROM shop_items AS existing_item
    WHERE existing_item.shop_id = s.shop_id
      AND existing_item.item_name = seed.item_name
  );

-- Verify the seeded shop/menu rows after import:
-- SELECT * FROM shops ORDER BY shop_id;
-- SELECT s.shop_name, c.category_name, i.item_name, i.price, i.stock,
--        i.is_available_today
-- FROM shop_items AS i
-- JOIN shops AS s ON s.shop_id = i.shop_id
-- JOIN categories AS c ON c.category_id = i.category_id AND c.shop_id = i.shop_id
-- ORDER BY s.shop_id, c.display_order, i.item_id;
