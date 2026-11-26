<?php
declare(strict_types=1);
/** Seller orders: filter by status, advance status, verify payment, cancel. */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/dbh.php';
require_once __DIR__ . '/../includes/seller_shell.php';

require_role('seller');

$base = defined('APP_BASE') ? APP_BASE : '';
$shopId = (int) current_user_shop_id();
$statuses = ['Pending', 'Preparing', 'Ready', 'Completed', 'Cancelled'];
$filter = (string) ($_GET['status'] ?? '');
if (!in_array($filter, $statuses, true)) {
    $filter = '';
}

$counts = ['All' => 0];
foreach ($statuses as $s) {
    $counts[$s] = 0;
}
foreach (db_all('SELECT order_status, COUNT(*) AS total FROM orders WHERE shop_id = ? GROUP BY order_status', [$shopId]) as $row) {
    $counts[(string) $row['order_status']] = (int) $row['total'];
    $counts['All'] += (int) $row['total'];
}

$params = [$shopId];
$where = 'WHERE o.shop_id = ?';
if ($filter !== '') {
    $where .= ' AND o.order_status = ?';
    $params[] = $filter;
}
$orders = db_all(
    "SELECT o.*, u.full_name AS buyer_name
       FROM orders o JOIN users u ON u.user_id = o.buyer_id
       $where ORDER BY o.order_id DESC LIMIT 200",
    $params
);
$next = ['Pending' => 'Preparing', 'Preparing' => 'Ready', 'Ready' => 'Completed'];
$back = 'orders.php' . ($filter !== '' ? '?status=' . urlencode($filter) : '');

seller_head('Orders', 'orders', 'Orders', 'Today at the counter', 'Only your shop’s orders appear here. Move each order along its status as you work.');
?>

<div class="seller-section">
  <div class="chip-row" style="margin-bottom:1rem">
    <a class="chip <?= $filter === '' ? 'is-active' : '' ?>" href="<?= e($base) ?>/seller/orders.php">All <span class="count"><?= $counts['All'] ?></span></a>
    <?php foreach ($statuses as $s): ?>
      <a class="chip <?= $filter === $s ? 'is-active' : '' ?>" href="<?= e($base) ?>/seller/orders.php?status=<?= urlencode($s) ?>">
        <?= e($s) ?> <span class="count"><?= $counts[$s] ?></span>
      </a>
    <?php endforeach; ?>
  </div>

  <div class="table-card">
    <?php if ($orders === []): ?>
      <p class="table-empty">No orders in this view yet.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Order</th>
              <th>Buyer</th>
              <th>Pickup</th>
              <th class="num">Total</th>
              <th>Status</th>
              <th>Payment</th>
              <th class="actions">Actions</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($orders as $o): ?>
            <?php $orderId = (int) $o['order_id']; ?>
            <tr>
              <td>
                <a href="<?= e($base) ?>/seller/order_receipt.php?order_id=<?= $orderId ?>">#<?= $orderId ?></a>
                <div class="tiny muted"><?= e((string) $o['created_at']) ?></div>
              </td>
              <td>
                <?= e((string) $o['buyer_name']) ?>
                <?php if ((string) ($o['mobile_number'] ?? '') !== ''): ?>
                  <div class="tiny muted"><?= e((string) $o['mobile_number']) ?></div>
                <?php endif; ?>
              </td>
              <td><?= $o['pickup_time'] !== null ? e((string) $o['pickup_time']) : 'ASAP' ?></td>
              <td class="num">₱<?= number_format((float) $o['total_amount'], 2) ?></td>
              <td><span class="pill <?= status_pill((string) $o['order_status']) ?>"><?= e((string) $o['order_status']) ?></span></td>
              <td>
                <span class="pill <?= payment_pill((string) $o['payment_status']) ?>"><?= e((string) $o['payment_status']) ?></span>
                <div class="tiny muted"><?= e((string) $o['payment_method']) ?></div>
                <?php if ((string) ($o['payment_proof_path'] ?? '') !== ''): ?>
                  <a class="tiny" href="<?= e($base) ?>/<?= e((string) $o['payment_proof_path']) ?>" target="_blank" rel="noopener">View proof</a>
                <?php endif; ?>
              </td>
              <td class="actions">
                <?php if (isset($next[$o['order_status']])): ?>
                  <form method="post" action="<?= e($base) ?>/actions/seller_process.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="op" value="advance">
                    <input type="hidden" name="order_id" value="<?= $orderId ?>">
                    <input type="hidden" name="next" value="<?= e($next[$o['order_status']]) ?>">
                    <input type="hidden" name="back" value="<?= e($back) ?>">
                    <button class="btn btn-small" type="submit">→ <?= e($next[$o['order_status']]) ?></button>
                  </form>
                <?php endif; ?>

                <?php if ($o['payment_status'] === 'For verification'): ?>
                  <form method="post" action="<?= e($base) ?>/actions/seller_process.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="op" value="verify_payment">
                    <input type="hidden" name="order_id" value="<?= $orderId ?>">
                    <input type="hidden" name="back" value="<?= e($back) ?>">
                    <button class="btn btn-small" type="submit">Verify payment</button>
                  </form>
                  <form method="post" action="<?= e($base) ?>/actions/seller_process.php" onsubmit="return confirm('Reject this payment proof?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="op" value="reject_payment">
                    <input type="hidden" name="order_id" value="<?= $orderId ?>">
                    <input type="hidden" name="back" value="<?= e($back) ?>">
                    <button class="btn btn-small btn-danger" type="submit">Reject</button>
                  </form>
                <?php elseif ($o['payment_status'] === 'Unpaid' && $o['payment_method'] === 'Counter' && $o['order_status'] !== 'Cancelled'): ?>
                  <form method="post" action="<?= e($base) ?>/actions/seller_process.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="op" value="mark_paid">
                    <input type="hidden" name="order_id" value="<?= $orderId ?>">
                    <input type="hidden" name="back" value="<?= e($back) ?>">
                    <button class="btn btn-small" type="submit">Mark paid</button>
                  </form>
                <?php endif; ?>

                <?php if (in_array($o['order_status'], ['Pending', 'Preparing'], true)): ?>
                  <form method="post" action="<?= e($base) ?>/actions/seller_process.php" onsubmit="return confirm('Cancel this order and return the stock?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="op" value="cancel">
                    <input type="hidden" name="order_id" value="<?= $orderId ?>">
                    <input type="hidden" name="back" value="<?= e($back) ?>">
                    <button class="btn btn-small btn-danger" type="submit">Cancel</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php seller_foot(); ?>
