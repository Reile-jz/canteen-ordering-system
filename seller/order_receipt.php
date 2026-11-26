<?php
declare(strict_types=1);
/** Printable order receipt for the seller's own shop. */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/dbh.php';
require_once __DIR__ . '/../includes/seller_shell.php';

require_role('seller');

$base = defined('APP_BASE') ? APP_BASE : '';
$shopId = (int) current_user_shop_id();
$orderId = (int) ($_GET['order_id'] ?? 0);

$order = db_one(
    'SELECT o.*, u.full_name AS buyer_name, s.shop_name
       FROM orders o
       JOIN users u ON u.user_id = o.buyer_id
       JOIN shops s ON s.shop_id = o.shop_id
      WHERE o.order_id = ? AND o.shop_id = ?',
    [$orderId, $shopId]
);
if ($order === null) {
    http_response_code(404);
    exit('Order not found for your shop.');
}
$items = db_all(
    'SELECT item_name_snapshot, unit_price, quantity, line_total
       FROM order_items WHERE order_id = ? AND shop_id = ? ORDER BY order_item_id',
    [$orderId, $shopId]
);

seller_head('Receipt #' . $orderId, 'orders', 'Order receipt', 'Order #' . $orderId, 'Print or save this receipt for your records.');
?>

<div class="receipt-sheet">
  <p class="label mono">QCU / C.O.S.T. · Seller copy</p>
  <h1 class="display small"><?= e((string) $order['shop_name']) ?></h1>
  <p class="receipt-meta">
    Order #<?= $orderId ?> · <?= e((string) $order['created_at']) ?><br>
    QCU Main Canteen · Shop #<?= $shopId ?>
  </p>

  <dl class="detail-list" style="margin-bottom:1.4rem">
    <div><dt>Buyer</dt><dd><?= e((string) $order['buyer_name']) ?></dd></div>
    <div><dt>Pickup name</dt><dd><?= e((string) $order['pickup_name']) ?></dd></div>
    <?php if ((string) ($order['mobile_number'] ?? '') !== ''): ?>
      <div><dt>Mobile</dt><dd><?= e((string) $order['mobile_number']) ?></dd></div>
    <?php endif; ?>
    <div><dt>Pickup time</dt><dd><?= $order['pickup_time'] !== null ? e((string) $order['pickup_time']) : 'As soon as possible' ?></dd></div>
    <div><dt>Order status</dt><dd><?= e((string) $order['order_status']) ?></dd></div>
    <div><dt>Payment</dt><dd><?= e((string) $order['payment_method']) ?> · <?= e((string) $order['payment_status']) ?></dd></div>
    <?php if ((string) ($order['order_notes'] ?? '') !== ''): ?>
      <div><dt>Note</dt><dd><?= e((string) $order['order_notes']) ?></dd></div>
    <?php endif; ?>
  </dl>

  <div class="table-wrap">
    <table>
      <thead><tr><th>Item</th><th class="num">Qty</th><th class="num">Unit</th><th class="num">Total</th></tr></thead>
      <tbody>
        <?php foreach ($items as $item): ?>
          <tr>
            <td><?= e((string) $item['item_name_snapshot']) ?></td>
            <td class="num"><?= (int) $item['quantity'] ?></td>
            <td class="num">₱<?= number_format((float) $item['unit_price'], 2) ?></td>
            <td class="num">₱<?= number_format((float) $item['line_total'], 2) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="receipt-totals">
    <div><span>Items</span><span><?= array_sum(array_column($items, 'quantity')) ?></span></div>
    <div class="grand"><span>Total</span><span>₱<?= number_format((float) $order['total_amount'], 2) ?></span></div>
  </div>
</div>

<div class="receipt-actions">
  <button class="btn btn-primary" type="button" onclick="window.print()">Print receipt</button>
  <a class="btn btn-ghost" href="<?= e($base) ?>/seller/orders.php">Back to orders</a>
</div>

<?php seller_foot(); ?>
