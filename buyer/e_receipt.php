<?php
declare(strict_types=1);
/**
 * E-receipt — one page: order id, items, total, pickup time, payment status.
 * Print / save as PDF uses the browser print dialog (rulebook).
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/dbh.php';

require_role('buyer');

$base = defined('APP_BASE') ? APP_BASE : '';
$orderId = (int) ($_GET['order_id'] ?? 0);
$order = db_one(
    'SELECT o.*, s.shop_name FROM orders o JOIN shops s ON s.shop_id = o.shop_id
      WHERE o.order_id = ? AND o.buyer_id = ?',
    [$orderId, current_user_id()]
);
if ($order === null) {
    http_response_code(404);
    exit('Order not found.');
}
$items = db_all(
    'SELECT item_name_snapshot, unit_price, quantity, line_total
       FROM order_items WHERE order_id = ? ORDER BY order_item_id',
    [$orderId]
);
$displayName = (string) $order['shop_name'];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>E-receipt #<?= $orderId ?> — C.O.S.T.</title>
  <link rel="stylesheet" href="<?= e($base) ?>/css/theme.css">
  <link rel="stylesheet" href="<?= e($base) ?>/css/pages/shop.css">
  <style>
    .receipt { max-width: 640px; margin: 32px auto; background: #fff; padding: 32px; border: 1px solid #e6d6b8; border-radius: 14px; }
    .receipt h1 { margin-bottom: 4px; }
    .receipt .meta { margin-bottom: 20px; }
    @media print { .no-print, .navbar, .footer { display: none !important; } body { background: #fff; } .receipt { border: 0; margin: 0; } }
  </style>
</head>
<body>
<?php require __DIR__ . '/../includes/navbar.php'; ?>
<main class="receipt">
  <p class="eyebrow">QCU C.O.S.T. · E-receipt</p>
  <h1 class="display small">Order #<?= $orderId ?></h1>
  <p class="meta muted"><?= e($displayName) ?> · Placed <?= e($order['created_at']) ?></p>

  <table>
    <thead><tr><th>Item</th><th>Qty</th><th>Unit</th><th>Total</th></tr></thead>
    <tbody>
      <?php foreach ($items as $item): ?>
        <tr>
          <td><?= e($item['item_name_snapshot']) ?></td>
          <td><?= (int) $item['quantity'] ?></td>
          <td>₱<?= number_format((float) $item['unit_price'], 2) ?></td>
          <td>₱<?= number_format((float) $item['line_total'], 2) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
    <tfoot><tr><th colspan="3">Total</th><th>₱<?= number_format((float) $order['total_amount'], 2) ?></th></tr></tfoot>
  </table>

  <dl class="totals">
    <div><dt>Pickup name</dt><dd><?= e($order['pickup_name']) ?></dd></div>
    <div><dt>Pickup time</dt><dd><?= $order['pickup_time'] !== null ? e($order['pickup_time']) : 'As soon as possible' ?></dd></div>
    <div><dt>Order status</dt><dd><?= e($order['order_status']) ?></dd></div>
    <div><dt>Payment method</dt><dd><?= e($order['payment_method']) ?></dd></div>
    <div><dt>Payment status</dt><dd><?= e($order['payment_status']) ?></dd></div>
    <?php if (($order['order_notes'] ?? '') !== ''): ?>
      <div><dt>Note</dt><dd><?= e($order['order_notes']) ?></dd></div>
    <?php endif; ?>
  </dl>

  <p class="no-print">
    <button class="btn" type="button" onclick="window.print()">Print / save as PDF</button>
    <a class="btn btn-ghost-outline" href="<?= e($base) ?>/buyer/my_orders.php">My orders</a>
  </p>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
