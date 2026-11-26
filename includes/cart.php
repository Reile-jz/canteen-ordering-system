<?php
declare(strict_types=1);
/**
 * Session-based cart.
 *
 * Rulebook: one shop per order. If an item from another shop is added,
 * the cart is cleared first. Prices are ALWAYS read from the database,
 * never from the browser, so a client cannot tamper with totals.
 */

require_once __DIR__ . '/dbh.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Return reserved stock for an order. Stock is deducted when the order is
 * placed, so every cancellation path must call this exactly once.
 */
function order_restore_stock(int $orderId, int $shopId): void
{
    $rows = db_all(
        'SELECT menu_item_id, quantity FROM order_items WHERE order_id = ? AND shop_id = ?',
        [$orderId, $shopId]
    );
    foreach ($rows as $row) {
        db_exec(
            'UPDATE shop_items SET stock = stock + ? WHERE item_id = ? AND shop_id = ?',
            [(int) $row['quantity'], (int) $row['menu_item_id'], $shopId]
        );
    }
}

function cart_get(): array
{
    $cart = $_SESSION['cart'] ?? null;
    if (!is_array($cart) || !isset($cart['items']) || !is_array($cart['items'])) {
        return ['shop_id' => null, 'items' => []];
    }
    $items = [];
    foreach ($cart['items'] as $id => $qty) {
        $items[(int) $id] = max(0, (int) $qty);
    }
    return [
        'shop_id' => isset($cart['shop_id']) ? (int) $cart['shop_id'] : null,
        'items' => array_filter($items),
    ];
}

function cart_clear(): void
{
    unset($_SESSION['cart']);
}

function cart_shop_id(): ?int
{
    return cart_get()['shop_id'];
}

/**
 * Add an item. Returns 'ok', 'missing', 'unavailable', or 'cleared'.
 */
function cart_add(int $itemId, int $qty): string
{
    $item = db_one(
        'SELECT item_id, shop_id, stock, is_available_today, is_active FROM shop_items WHERE item_id = ?',
        [$itemId]
    );
    if ($item === null || (int) $item['is_active'] !== 1) {
        return 'missing';
    }
    if ((int) $item['is_available_today'] !== 1 || (int) $item['stock'] <= 0) {
        return 'unavailable';
    }

    $cart = cart_get();
    if ($cart['shop_id'] !== null && $cart['shop_id'] !== (int) $item['shop_id']) {
        cart_clear(); // rulebook: clear the cart when switching shops
        $cart = cart_get();
    }
    $cart['shop_id'] = (int) $item['shop_id'];
    $cart['items'][$itemId] = min(
        (int) $item['stock'],
        ($cart['items'][$itemId] ?? 0) + max(1, $qty)
    );
    $_SESSION['cart'] = $cart;
    return 'ok';
}

function cart_set_qty(int $itemId, int $qty): void
{
    $cart = cart_get();
    if ($qty <= 0) {
        unset($cart['items'][$itemId]);
    } else {
        $item = db_one('SELECT stock FROM shop_items WHERE item_id = ?', [$itemId]);
        if ($item !== null) {
            $cart['items'][$itemId] = min((int) $item['stock'], $qty);
        }
    }
    if ($cart['items'] === []) {
        cart_clear();
    } else {
        $_SESSION['cart'] = $cart;
    }
}

function cart_remove(int $itemId): void
{
    cart_set_qty($itemId, 0);
}

/**
 * Cart lines with server-side prices. Invalid/stale items are dropped.
 *
 * @return array<int, array<string, mixed>>
 */
function cart_lines(): array
{
    $cart = cart_get();
    if ($cart['items'] === []) {
        return [];
    }
    $ids = array_keys($cart['items']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $rows = db_all(
        "SELECT i.item_id, i.shop_id, i.item_name, i.price, i.image_path, i.is_available_today, i.stock,
                c.category_name
           FROM shop_items i
           LEFT JOIN categories c ON c.category_id = i.category_id AND c.shop_id = i.shop_id
          WHERE i.item_id IN ($placeholders)",
        $ids
    );
    $lines = [];
    foreach ($rows as $row) {
        $id = (int) $row['item_id'];
        $qty = $cart['items'][$id] ?? 0;
        if ($qty <= 0 || (int) $row['shop_id'] !== $cart['shop_id']) {
            continue;
        }
        $row['quantity'] = $qty;
        $row['line_total'] = ((float) $row['price']) * $qty;
        $lines[] = $row;
    }
    return $lines;
}

function cart_count(): int
{
    return array_sum(array_column(cart_lines(), 'quantity'));
}

function cart_total(): float
{
    return (float) array_sum(array_column(cart_lines(), 'line_total'));
}

function cart_image(array $line): string
{
    $path = $line['image_path'] ?? null;
    return ($path !== null && $path !== '') ? (string) $path : 'assets/default-dish.svg';
}

/** Quantity of one item currently in the cart. */
function cart_qty(int $itemId): int
{
    $cart = cart_get();
    return (int) ($cart['items'][$itemId] ?? 0);
}

/** Raw cart state (shop_id + items map). Convenience alias. */
function cart_state(): array
{
    return cart_get();
}
