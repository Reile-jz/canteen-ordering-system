-- ============================================================
-- C.O.S.T. — Shop #1 (Canteen 1) menu seed
-- Source: MENU - QCUCOST .pdf, page 1 (the official menu)
-- Rulebook: exactly 2 shops; no dated menus; stock + available-today
-- are seller-controlled. Stock values below are demo defaults.
-- Safe to re-run: rows are inserted only when missing.
-- ============================================================

-- --- categories -------------------------------------------------
INSERT INTO categories (shop_id, category_name, display_order, is_active)
SELECT 1, 'Lunch Meals with Rice - P40', 1, 1
WHERE NOT EXISTS (
  SELECT 1 FROM categories WHERE shop_id = 1 AND category_name = 'Lunch Meals with Rice - P40'
);

INSERT INTO categories (shop_id, category_name, display_order, is_active)
SELECT 1, 'Lunch Meals with Rice - P35', 2, 1
WHERE NOT EXISTS (
  SELECT 1 FROM categories WHERE shop_id = 1 AND category_name = 'Lunch Meals with Rice - P35'
);

INSERT INTO categories (shop_id, category_name, display_order, is_active)
SELECT 1, 'Breakfast - P25', 3, 1
WHERE NOT EXISTS (
  SELECT 1 FROM categories WHERE shop_id = 1 AND category_name = 'Breakfast - P25'
);

SELECT category_id INTO @cat40 FROM categories
 WHERE shop_id = 1 AND category_name = 'Lunch Meals with Rice - P40';
SELECT category_id INTO @cat35 FROM categories
 WHERE shop_id = 1 AND category_name = 'Lunch Meals with Rice - P35';
SELECT category_id INTO @cat25 FROM categories
 WHERE shop_id = 1 AND category_name = 'Breakfast - P25';

-- --- items ------------------------------------------------------
-- P40 lunch meals
INSERT INTO shop_items (shop_id, category_id, item_name, price, stock, is_available_today, is_active)
SELECT 1, @cat40, n.name, 40.00, 20, 1, 1
FROM (SELECT 'Burger Steak' AS name UNION ALL SELECT 'Embotido' UNION ALL SELECT 'Skinless (2pcs)') n
WHERE NOT EXISTS (
  SELECT 1 FROM shop_items i WHERE i.shop_id = 1 AND i.item_name = n.name
);

-- P35 lunch meals
INSERT INTO shop_items (shop_id, category_id, item_name, price, stock, is_available_today, is_active)
SELECT 1, @cat35, n.name, 35.00, 20, 1, 1
FROM (SELECT 'Chicken Siomai' AS name UNION ALL SELECT 'Egg' UNION ALL SELECT 'Spaghetti'
      UNION ALL SELECT 'Pansit' UNION ALL SELECT 'Palabok') n
WHERE NOT EXISTS (
  SELECT 1 FROM shop_items i WHERE i.shop_id = 1 AND i.item_name = n.name
);

-- P25 breakfast / snacks
INSERT INTO shop_items (shop_id, category_id, item_name, price, stock, is_available_today, is_active)
SELECT 1, @cat25, n.name, 25.00, 20, 1, 1
FROM (SELECT 'Champorado' AS name UNION ALL SELECT 'Tinapay' UNION ALL SELECT 'Chocolate'
      UNION ALL SELECT 'Munggo' UNION ALL SELECT 'Tuna Roll' UNION ALL SELECT 'Ham and Cheese') n
WHERE NOT EXISTS (
  SELECT 1 FROM shop_items i WHERE i.shop_id = 1 AND i.item_name = n.name
);

-- --- demo availability ------------------------------------------
-- The rulebook gives sellers the availability toggle and stock fields.
-- Both shops start available with modest stock so the pages are testable.
UPDATE shop_items SET is_available_today = 1, stock = 20
WHERE shop_id IN (1, 2) AND stock = 0;
