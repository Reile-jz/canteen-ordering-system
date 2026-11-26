-- =========================================================
-- 04_shop_names.sql — shop display names (2026-11-26)
-- =========================================================
-- Decision: the database is the single source of truth for shop names.
-- Shop #1 keeps the name from the official menu PDF.
-- Shop #2 keeps the "Kainah Diner" branding chosen by the project owner.
--
-- Re-runnable. Applying this removes the hardcoded shop_id === 2 overrides
-- that used to live in the PHP pages.

UPDATE shops SET shop_name = 'Canteen 1'     WHERE shop_code = 'STALL-1';
UPDATE shops SET shop_name = 'Kainah Diner'  WHERE shop_code = 'STALL-2';
