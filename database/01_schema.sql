-- C.O.S.T. (Canteen Ordering System and Tracker)
-- Phase 1 database foundation for exactly two shops.
-- Target: MySQL 8.0+ or MariaDB 10.4+ (XAMPP-compatible).
-- Import this file before 02_seed_shops_and_shop2_menu.sql.
-- IMPORTANT: this is a fresh-schema script, not a migration. Back up and
-- remove/rename an existing cost_db database before importing if it contains
-- the old November 18 draft. This script intentionally fails on old tables
-- rather than silently pretending they have been upgraded.

CREATE DATABASE IF NOT EXISTS cost_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE cost_db;

-- SHOPS: both shops share the same application and table structure.
CREATE TABLE shops (
    shop_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    shop_code VARCHAR(20) NOT NULL,
    shop_name VARCHAR(100) NOT NULL,
    description TEXT NULL,
    is_open TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (shop_id),
    UNIQUE KEY uq_shops_code (shop_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- USERS: buyers register themselves; seller accounts are created separately
-- by database/setup_sellers.php. A seller is assigned to exactly one shop.
CREATE TABLE users (
    user_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('buyer', 'seller') NOT NULL DEFAULT 'buyer',
    shop_id INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id),
    UNIQUE KEY uq_users_email (email),
    -- MySQL permits multiple NULLs in a unique index. This allows many buyers
    -- with no shop_id, but at most one seller account for each shop.
    UNIQUE KEY uq_users_shop_id (shop_id),
    KEY idx_users_role (role),
    CONSTRAINT chk_users_role_shop CHECK (
        (role = 'buyer' AND shop_id IS NULL) OR
        (role = 'seller' AND shop_id IS NOT NULL)
    ),
    CONSTRAINT fk_users_shop
      FOREIGN KEY (shop_id) REFERENCES shops (shop_id)
      ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- CATEGORIES belong to one shop. Category names need only be unique inside
-- their own shop, not across the entire system.
CREATE TABLE categories (
    category_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    shop_id INT UNSIGNED NOT NULL,
    category_name VARCHAR(80) NOT NULL,
    display_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (category_id),
    UNIQUE KEY uq_categories_shop_name (shop_id, category_name),
    UNIQUE KEY uq_categories_id_shop (category_id, shop_id),
    CONSTRAINT fk_categories_shop
      FOREIGN KEY (shop_id) REFERENCES shops (shop_id)
      ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- SHOP_ITEMS are menu entries. stock and available_today are independent:
-- the seller controls stock and the daily availability toggle.
CREATE TABLE shop_items (
    item_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    shop_id INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    item_name VARCHAR(120) NOT NULL,
    description TEXT NULL,
    price DECIMAL(10,2) NOT NULL,
    stock INT UNSIGNED NOT NULL DEFAULT 0,
    is_available_today TINYINT(1) NOT NULL DEFAULT 0,
    image_path VARCHAR(255) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (item_id),
    UNIQUE KEY uq_shop_items_id_shop (item_id, shop_id),
    KEY idx_shop_items_shop_category (shop_id, category_id),
    KEY idx_shop_items_available (shop_id, is_available_today, is_active),
    CONSTRAINT chk_shop_items_price CHECK (price >= 0),
    CONSTRAINT fk_shop_items_shop
      FOREIGN KEY (shop_id) REFERENCES shops (shop_id)
      ON UPDATE CASCADE ON DELETE RESTRICT,
    -- Composite FK prevents an item from using a category belonging to
    -- the other shop.
    CONSTRAINT fk_shop_items_category
      FOREIGN KEY (category_id, shop_id)
      REFERENCES categories (category_id, shop_id)
      ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ORDERS store the buyer, the one shop for the whole order, pickup details,
-- payment details and the status values specified in COST Decisions.
CREATE TABLE orders (
    order_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    buyer_id INT UNSIGNED NOT NULL,
    shop_id INT UNSIGNED NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    pickup_time TIME NULL, -- NULL represents ASAP; a selected time is stored as TIME.
    pickup_name VARCHAR(100) NOT NULL,
    mobile_number VARCHAR(25) NULL,
    order_notes VARCHAR(500) NULL,
    order_status ENUM('Pending', 'Preparing', 'Ready', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Pending',
    payment_method ENUM('Counter', 'E-Wallet') NOT NULL,
    payment_status ENUM('Unpaid', 'For verification', 'Paid') NOT NULL DEFAULT 'Unpaid',
    payment_proof_path VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (order_id),
    UNIQUE KEY uq_orders_id_shop (order_id, shop_id),
    KEY idx_orders_buyer_created (buyer_id, created_at),
    KEY idx_orders_shop_status_created (shop_id, order_status, created_at),
    KEY idx_orders_payment_status (shop_id, payment_status),
    CONSTRAINT chk_orders_total CHECK (total_amount >= 0),
    CONSTRAINT fk_orders_buyer
      FOREIGN KEY (buyer_id) REFERENCES users (user_id)
      ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_orders_shop
      FOREIGN KEY (shop_id) REFERENCES shops (shop_id)
      ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ORDER_ITEMS preserve the purchased name and price as snapshots. The
-- composite foreign keys guarantee that the item and order belong to the
-- same shop, enforcing the one-shop-per-order rule at database level.
CREATE TABLE order_items (
    order_item_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id BIGINT UNSIGNED NOT NULL,
    shop_id INT UNSIGNED NOT NULL,
    menu_item_id INT UNSIGNED NOT NULL,
    item_name_snapshot VARCHAR(120) NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    line_total DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (order_item_id),
    KEY idx_order_items_order (order_id),
    KEY idx_order_items_menu_item (menu_item_id),
    CONSTRAINT chk_order_items_price CHECK (unit_price >= 0 AND line_total >= 0),
    CONSTRAINT chk_order_items_quantity CHECK (quantity > 0),
    CONSTRAINT fk_order_items_order_shop
      FOREIGN KEY (order_id, shop_id)
      REFERENCES orders (order_id, shop_id)
      ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_order_items_menu_shop
      FOREIGN KEY (menu_item_id, shop_id)
      REFERENCES shop_items (item_id, shop_id)
      ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- CONTACT_MESSAGES support the inquiry forms on the main dashboard and
-- individual shop pages. shop_id NULL means a general/main-dashboard inquiry.
CREATE TABLE contact_messages (
    contact_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    shop_id INT UNSIGNED NULL,
    sender_name VARCHAR(100) NOT NULL,
    sender_email VARCHAR(150) NOT NULL,
    subject VARCHAR(150) NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (contact_id),
    KEY idx_contact_shop_created (shop_id, created_at),
    CONSTRAINT fk_contact_messages_shop
      FOREIGN KEY (shop_id) REFERENCES shops (shop_id)
      ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Expected table count: 7 (the original six plus contact_messages).
