<?php
declare(strict_types=1);
/**
 * Seller-side form handlers. Every query is scoped to the seller's shop.
 *
 * Decisions implemented here:
 *  - Pending > Preparing > Ready > Completed/Cancelled
 *  - stock was reserved when the order was placed, so cancelling restores it
 *  - sellers may cancel while Pending or Preparing
 *  - Unpaid > For verification > Paid, with a reject path back to Unpaid
 *  - shop open/closed toggle (drives the buyer shop cards and ordering)
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/dbh.php';
require_once __DIR__ . '/../includes/cart.php';

csrf_check();
require_role('seller');

$base = defined('APP_BASE') ? APP_BASE : '';
$shopId = current_user_shop_id();
if ($shopId === null) {
    http_response_code(403);
    exit('This seller account has no shop assigned.');
}
$op = (string) ($_POST['op'] ?? '');
$back = (string) ($_POST['back'] ?? 'orders.php');
if (!preg_match('#^[a-z_]+\.php(?:\?[A-Za-z0-9_=&%.-]+)?$#', $back)) {
    $back = 'orders.php';
}
$redirect = function () use ($base, $back): never {
    header('Location: ' . $base . '/seller/' . $back);
    exit;
};

if ($op === 'advance') {
    $orderId = (int) ($_POST['order_id'] ?? 0);
    $next = (string) ($_POST['next'] ?? '');
    $allowed = ['Pending' => 'Preparing', 'Preparing' => 'Ready', 'Ready' => 'Completed'];
    $order = db_one('SELECT order_status FROM orders WHERE order_id = ? AND shop_id = ?', [$orderId, $shopId]);
    if ($order !== null && isset($allowed[$order['order_status']]) && $allowed[$order['order_status']] === $next) {
        db_exec('UPDATE orders SET order_status = ? WHERE order_id = ? AND shop_id = ?', [$next, $orderId, $shopId]);
        flash_set('ok', 'Order #' . $orderId . ' moved to ' . $next . '.');
    }
    $redirect();
}

if ($op === 'cancel') {
    $orderId = (int) ($_POST['order_id'] ?? 0);
    try {
        db()->begin_transaction();
        $changed = db_exec(
            "UPDATE orders SET order_status = 'Cancelled'
              WHERE order_id = ? AND shop_id = ? AND order_status IN ('Pending', 'Preparing')",
            [$orderId, $shopId]
        );
        if ($changed === 1) {
            order_restore_stock($orderId, $shopId);
        }
        db()->commit();
        flash_set($changed === 1 ? 'ok' : 'error', $changed === 1
            ? 'Order #' . $orderId . ' cancelled and stock returned.'
            : 'That order can no longer be cancelled.');
    } catch (Throwable $e) {
        db()->rollback();
        error_log('C.O.S.T. seller cancel failed: ' . $e->getMessage());
        flash_set('error', 'The cancellation could not be saved. Please try again.');
    }
    $redirect();
}

if ($op === 'verify_payment') {
    $orderId = (int) ($_POST['order_id'] ?? 0);
    $changed = db_exec(
        "UPDATE orders SET payment_status = 'Paid'
          WHERE order_id = ? AND shop_id = ? AND payment_status = 'For verification'",
        [$orderId, $shopId]
    );
    flash_set($changed === 1 ? 'ok' : 'error', $changed === 1
        ? 'Payment for order #' . $orderId . ' marked as paid.'
        : 'That payment is not awaiting verification.');
    $redirect();
}

if ($op === 'mark_paid') {
    $orderId = (int) ($_POST['order_id'] ?? 0);
    $changed = db_exec(
        "UPDATE orders SET payment_status = 'Paid'
          WHERE order_id = ? AND shop_id = ? AND payment_status = 'Unpaid' AND payment_method = 'Counter'",
        [$orderId, $shopId]
    );
    flash_set($changed === 1 ? 'ok' : 'error', $changed === 1
        ? 'Counter payment for order #' . $orderId . ' marked as paid.'
        : 'That order cannot be marked paid here.');
    $redirect();
}

if ($op === 'reject_payment') {
    $orderId = (int) ($_POST['order_id'] ?? 0);
    $changed = db_exec(
        "UPDATE orders SET payment_status = 'Unpaid'
          WHERE order_id = ? AND shop_id = ? AND payment_status = 'For verification'",
        [$orderId, $shopId]
    );
    flash_set($changed === 1 ? 'ok' : 'error', $changed === 1
        ? 'Payment proof for order #' . $orderId . ' rejected. The buyer must settle at the counter.'
        : 'That payment is not awaiting verification.');
    $redirect();
}

if ($op === 'shop_toggle') {
    $row = db_one('SELECT is_open FROM shops WHERE shop_id = ?', [$shopId]);
    if ($row !== null) {
        $open = (int) $row['is_open'] === 1 ? 0 : 1;
        db_exec('UPDATE shops SET is_open = ? WHERE shop_id = ?', [$open, $shopId]);
        flash_set('ok', $open === 1 ? 'Your shop is now open for orders.' : 'Your shop is now closed.');
    }
    $redirect();
}

if ($op === 'item_add' || $op === 'item_update') {
    $itemId = (int) ($_POST['item_id'] ?? 0);
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $name = trim((string) ($_POST['item_name'] ?? ''));
    $price = round((float) ($_POST['price'] ?? 0), 2);
    $description = trim((string) ($_POST['description'] ?? ''));
    $stock = max(0, (int) ($_POST['stock'] ?? 0));
    $available = isset($_POST['is_available_today']) ? 1 : 0;
    $category = db_one('SELECT category_id FROM categories WHERE category_id = ? AND shop_id = ?', [$categoryId, $shopId]);
    if ($category === null || $name === '' || $price < 0) {
        flash_set('error', 'Pick one of your own categories, enter a name and a valid price.');
        $redirect();
    }
    if ($op === 'item_add') {
        db_exec(
            'INSERT INTO shop_items (shop_id, category_id, item_name, description, price, stock, is_available_today, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, 1)',
            [$shopId, $categoryId, $name, $description !== '' ? $description : null, $price, $stock, $available]
        );
        flash_set('ok', $name . ' added to your menu.');
    } else {
        db_exec(
            'UPDATE shop_items SET category_id = ?, item_name = ?, description = ?, price = ?
              WHERE item_id = ? AND shop_id = ?',
            [$categoryId, $name, $description !== '' ? $description : null, $price, $itemId, $shopId]
        );
        flash_set('ok', $name . ' updated.');
    }
    $redirect();
}

if ($op === 'item_delete') {
    $itemId = (int) ($_POST['item_id'] ?? 0);
    try {
        db_exec('DELETE FROM shop_items WHERE item_id = ? AND shop_id = ?', [$itemId, $shopId]);
        flash_set('ok', 'Item removed from the menu.');
    } catch (Throwable $e) {
        // An item that already appears in an order cannot be hard-deleted.
        error_log('C.O.S.T. item delete blocked: ' . $e->getMessage());
        db_exec('UPDATE shop_items SET is_active = 0, is_available_today = 0 WHERE item_id = ? AND shop_id = ?', [$itemId, $shopId]);
        flash_set('ok', 'Item had past orders, so it was archived instead of deleted.');
    }
    $redirect();
}

if ($op === 'stock') {
    $itemId = (int) ($_POST['item_id'] ?? 0);
    $stock = max(0, (int) ($_POST['stock'] ?? 0));
    $available = isset($_POST['is_available_today']) ? 1 : 0;
    db_exec(
        'UPDATE shop_items SET stock = ?, is_available_today = ? WHERE item_id = ? AND shop_id = ?',
        [$stock, $available, $itemId, $shopId]
    );
    $redirect();
}

if ($op === 'stock_bulk') {
    $stocks = $_POST['stock'] ?? [];
    $availableIds = array_map('intval', (array) ($_POST['available'] ?? []));
    if (is_array($stocks)) {
        foreach ($stocks as $itemId => $qty) {
            $itemId = (int) $itemId;
            if ($itemId <= 0) {
                continue;
            }
            db_exec(
                'UPDATE shop_items SET stock = ?, is_available_today = ? WHERE item_id = ? AND shop_id = ?',
                [max(0, (int) $qty), in_array($itemId, $availableIds, true) ? 1 : 0, $itemId, $shopId]
            );
        }
    }
    flash_set('ok', 'Stock and availability updated.');
    $redirect();
}

http_response_code(400);
exit('Unknown action.');
