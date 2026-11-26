<?php
declare(strict_types=1);
/**
 * Seller sales.
 *
 * Date filter on top (today / this week / this month / custom range) and three
 * sub-tabs:
 *   Statistics (default) — KPI cards + CSS bar charts, fastest to read.
 *   Summary              — the same numbers as tables; every row links down to
 *                          the matching Detailed rows.
 *   Detailed             — one row per ordered item: buyer name, order id,
 *                          pickup time, item, qty, unit price, line total.
 *
 * Revenue rule (decision): only Completed orders count as sales. Cancelled
 * orders are excluded from revenue but still visible in counts/detail.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/dbh.php';
require_once __DIR__ . '/../includes/seller_shell.php';

require_role('seller');

$base = defined('APP_BASE') ? APP_BASE : '';
$shopId = (int) current_user_shop_id();

/** @return string Y-m-d */
$validDate = function (mixed $value): ?string {
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        return null;
    }
    [$y, $m, $d] = array_map('intval', explode('-', $value));
    return checkdate($m, $d, $y) ? $value : null;
};

$preset = (string) ($_GET['preset'] ?? 'today');
if (!in_array($preset, ['today', 'week', 'month', 'custom'], true)) {
    $preset = 'today';
}
$today = new DateTimeImmutable('today');

if ($preset === 'week') {
    $from = $today->modify('monday this week');
    $to = $today;
} elseif ($preset === 'month') {
    $from = $today->modify('first day of this month');
    $to = $today;
} elseif ($preset === 'custom') {
    $from = $validDate($_GET['from'] ?? null) !== null ? new DateTimeImmutable((string) $validDate($_GET['from'] ?? null)) : $today;
    $to = $validDate($_GET['to'] ?? null) !== null ? new DateTimeImmutable((string) $validDate($_GET['to'] ?? null)) : $today;
    if ($from > $to) {
        [$from, $to] = [$to, $from];
    }
} else {
    $from = $today;
    $to = $today;
}
$fromStr = $from->format('Y-m-d');
$toStr = $to->format('Y-m-d');

$tab = (string) ($_GET['tab'] ?? 'stats');
if (!in_array($tab, ['stats', 'summary', 'detail'], true)) {
    $tab = 'stats';
}
$statuses = ['Pending', 'Preparing', 'Ready', 'Completed', 'Cancelled'];
$detailStatus = (string) ($_GET['status'] ?? '');
if (!in_array($detailStatus, $statuses, true)) {
    $detailStatus = '';
}
$detailDay = $validDate($_GET['day'] ?? null) ?? '';

$range = [$shopId, $fromStr, $toStr];

// ---- headline numbers -------------------------------------------------
$head = db_one(
    "SELECT COUNT(*) AS placed,
            COALESCE(SUM(order_status = 'Completed'), 0) AS completed,
            COALESCE(SUM(order_status = 'Cancelled'), 0) AS cancelled,
            COALESCE(SUM(CASE WHEN order_status = 'Completed' THEN total_amount ELSE 0 END), 0) AS revenue,
            COALESCE(SUM(CASE WHEN payment_status = 'Paid' THEN 1 ELSE 0 END), 0) AS paid_orders
       FROM orders
      WHERE shop_id = ? AND DATE(created_at) BETWEEN ? AND ?",
    $range
);
$placed = (int) ($head['placed'] ?? 0);
$completed = (int) ($head['completed'] ?? 0);
$cancelled = (int) ($head['cancelled'] ?? 0);
$revenue = (float) ($head['revenue'] ?? 0);
$paidOrders = (int) ($head['paid_orders'] ?? 0);
$avgOrder = $completed > 0 ? $revenue / $completed : 0.0;

$itemsSold = (int) db_value(
    "SELECT COALESCE(SUM(oi.quantity), 0)
       FROM order_items oi JOIN orders o ON o.order_id = oi.order_id
      WHERE o.shop_id = ? AND o.order_status = 'Completed' AND DATE(o.created_at) BETWEEN ? AND ?",
    $range
);

// ---- per day ----------------------------------------------------------
$perDay = db_all(
    "SELECT DATE(created_at) AS day,
            COUNT(*) AS placed,
            COALESCE(SUM(order_status = 'Completed'), 0) AS completed,
            COALESCE(SUM(order_status = 'Cancelled'), 0) AS cancelled,
            COALESCE(SUM(CASE WHEN order_status = 'Completed' THEN total_amount ELSE 0 END), 0) AS revenue
       FROM orders
      WHERE shop_id = ? AND DATE(created_at) BETWEEN ? AND ?
   GROUP BY DATE(created_at)
   ORDER BY day",
    $range
);

// ---- per status -------------------------------------------------------
$perStatus = [];
foreach ($statuses as $s) {
    $perStatus[$s] = ['orders' => 0, 'items' => 0, 'revenue' => 0.0];
}
foreach (db_all(
    'SELECT order_status, COUNT(*) AS orders, COALESCE(SUM(total_amount), 0) AS revenue
       FROM orders WHERE shop_id = ? AND DATE(created_at) BETWEEN ? AND ?
   GROUP BY order_status',
    $range
) as $row) {
    $key = (string) $row['order_status'];
    if (isset($perStatus[$key])) {
        $perStatus[$key]['orders'] = (int) $row['orders'];
        $perStatus[$key]['revenue'] = (float) $row['revenue'];
    }
}
foreach (db_all(
    'SELECT o.order_status, COALESCE(SUM(oi.quantity), 0) AS items
       FROM order_items oi JOIN orders o ON o.order_id = oi.order_id
      WHERE o.shop_id = ? AND DATE(o.created_at) BETWEEN ? AND ?
   GROUP BY o.order_status',
    $range
) as $row) {
    $key = (string) $row['order_status'];
    if (isset($perStatus[$key])) {
        $perStatus[$key]['items'] = (int) $row['items'];
    }
}

// ---- top items (completed only) --------------------------------------
$topItems = db_all(
    "SELECT oi.item_name_snapshot, SUM(oi.quantity) AS qty, SUM(oi.line_total) AS amount
       FROM order_items oi JOIN orders o ON o.order_id = oi.order_id
      WHERE o.shop_id = ? AND o.order_status = 'Completed' AND DATE(o.created_at) BETWEEN ? AND ?
   GROUP BY oi.item_name_snapshot
   ORDER BY qty DESC, amount DESC
      LIMIT 8",
    $range
);

// ---- detailed rows ----------------------------------------------------
$detailSql =
    'SELECT o.order_id, o.created_at, o.pickup_time, o.order_status, o.payment_status, o.payment_method,
            o.total_amount, u.full_name AS buyer_name,
            oi.item_name_snapshot, oi.quantity, oi.unit_price, oi.line_total
       FROM order_items oi
       JOIN orders o ON o.order_id = oi.order_id
       JOIN users u ON u.user_id = o.buyer_id
      WHERE o.shop_id = ? AND DATE(o.created_at) BETWEEN ? AND ?';
$detailParams = $range;
if ($detailStatus !== '') {
    $detailSql .= ' AND o.order_status = ?';
    $detailParams[] = $detailStatus;
}
if ($detailDay !== '') {
    $detailSql .= ' AND DATE(o.created_at) = ?';
    $detailParams[] = $detailDay;
}
$detailSql .= ' ORDER BY o.order_id DESC, oi.order_item_id LIMIT 500';
$detailRows = db_all($detailSql, $detailParams);

$maxDayRevenue = 0.0;
foreach ($perDay as $row) {
    $maxDayRevenue = max($maxDayRevenue, (float) $row['revenue']);
}
$maxItemQty = 0;
foreach ($topItems as $row) {
    $maxItemQty = max($maxItemQty, (int) $row['qty']);
}

$queryBase = ['preset' => $preset, 'from' => $fromStr, 'to' => $toStr];
$link = function (array $extra) use ($base, $queryBase): string {
    return e($base) . '/seller/sales.php?' . http_build_query(array_merge($queryBase, $extra));
};

seller_head('Sales', 'sales', 'Sales', 'How the shop is doing', 'Statistics is the fast read; Summary is the table version; every row drills into Detailed.');
?>

<form class="filter-bar" method="get" action="<?= e($base) ?>/seller/sales.php">
  <input type="hidden" name="tab" value="<?= e($tab) ?>">
  <div class="chip-row" style="align-self:center">
    <?php foreach (['today' => 'Today', 'week' => 'This week', 'month' => 'This month'] as $key => $label): ?>
      <a class="chip <?= $preset === $key ? 'is-active' : '' ?>" href="<?= $link(['tab' => $tab, 'preset' => $key]) ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
  </div>
  <div class="field">
    <label for="from">From</label>
    <input id="from" name="from" type="date" value="<?= e($fromStr) ?>" max="<?= e($today->format('Y-m-d')) ?>">
  </div>
  <div class="field">
    <label for="to">To</label>
    <input id="to" name="to" type="date" value="<?= e($toStr) ?>" max="<?= e($today->format('Y-m-d')) ?>">
  </div>
  <div class="field" style="min-width:0">
    <label>&nbsp;</label>
    <button class="btn btn-small" type="submit" name="preset" value="custom">Apply range</button>
  </div>
  <span class="spacer"></span>
  <p class="tiny muted" style="margin:0;align-self:center"><?= e($fromStr) ?> → <?= e($toStr) ?> · <?= $placed ?> orders</p>
</form>

<nav class="chip-row" style="margin-bottom:1.2rem" aria-label="Sales views">
  <a class="chip <?= $tab === 'stats' ? 'is-active' : '' ?>" href="<?= $link(['tab' => 'stats']) ?>">Statistics</a>
  <a class="chip <?= $tab === 'summary' ? 'is-active' : '' ?>" href="<?= $link(['tab' => 'summary']) ?>">Summary</a>
  <a class="chip <?= $tab === 'detail' ? 'is-active' : '' ?>" href="<?= $link(['tab' => 'detail']) ?>">Detailed</a>
</nav>

<?php if ($tab === 'stats'): ?>
  <section class="seller-section">
    <div class="stat-grid">
      <div class="stat-card">
        <p class="stat-label">Revenue (completed)</p>
        <p class="stat-value">₱<?= number_format($revenue, 2) ?></p>
        <p class="stat-note">Only Completed orders count as sales.</p>
      </div>
      <div class="stat-card">
        <p class="stat-label">Orders placed</p>
        <p class="stat-value is-ink"><?= $placed ?></p>
        <p class="stat-note"><?= $completed ?> completed · <?= $cancelled ?> cancelled</p>
      </div>
      <div class="stat-card">
        <p class="stat-label">Items sold</p>
        <p class="stat-value is-ink"><?= $itemsSold ?></p>
        <p class="stat-note">Servings in completed orders.</p>
      </div>
      <div class="stat-card">
        <p class="stat-label">Average order</p>
        <p class="stat-value">₱<?= number_format($avgOrder, 2) ?></p>
        <p class="stat-note"><?= $paidOrders ?> order(s) marked paid.</p>
      </div>
    </div>
  </section>

  <section class="seller-section split">
    <div class="panel">
      <div class="panel-head">
        <h2 class="h2">Revenue per day</h2>
        <span class="label">Completed only</span>
      </div>
      <?php if ($perDay === [] || $maxDayRevenue <= 0): ?>
        <p class="muted">No completed sales in this range yet.</p>
      <?php else: ?>
        <div class="chart">
          <?php foreach ($perDay as $row): ?>
            <?php $pct = $maxDayRevenue > 0 ? ((float) $row['revenue'] / $maxDayRevenue) * 100 : 0; ?>
            <div class="chart-row">
              <span class="chart-label"><?= e(date('D d', strtotime((string) $row['day']))) ?></span>
              <span class="chart-track"><span class="chart-fill" style="width:<?= number_format($pct, 1, '.', '') ?>%"></span></span>
              <span class="chart-value">₱<?= number_format((float) $row['revenue'], 2) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <div class="panel">
      <div class="panel-head">
        <h2 class="h2">Best sellers</h2>
        <span class="label">By servings</span>
      </div>
      <?php if ($topItems === []): ?>
        <p class="muted">Nothing sold in this range yet.</p>
      <?php else: ?>
        <div class="chart">
          <?php foreach ($topItems as $row): ?>
            <?php $pct = $maxItemQty > 0 ? ((int) $row['qty'] / $maxItemQty) * 100 : 0; ?>
            <div class="chart-row">
              <span class="chart-label" title="<?= e((string) $row['item_name_snapshot']) ?>"><?= e(mb_strimwidth((string) $row['item_name_snapshot'], 0, 12, '…')) ?></span>
              <span class="chart-track"><span class="chart-fill is-soft" style="width:<?= number_format($pct, 1, '.', '') ?>%"></span></span>
              <span class="chart-value"><?= (int) $row['qty'] ?> × · ₱<?= number_format((float) $row['amount'], 2) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>

<?php elseif ($tab === 'summary'): ?>
  <section class="seller-section">
    <div class="panel-head">
      <h2 class="h2">By status</h2>
      <span class="label">Click a row to open its detailed rows</span>
    </div>
    <div class="table-card">
      <div class="table-wrap">
        <table>
          <thead><tr><th>Status</th><th class="num">Orders</th><th class="num">Items</th><th class="num">Amount</th><th class="actions"></th></tr></thead>
          <tbody>
            <?php foreach ($statuses as $s): ?>
              <?php $row = $perStatus[$s]; ?>
              <tr>
                <td><span class="pill <?= status_pill($s) ?>"><?= e($s) ?></span></td>
                <td class="num"><?= $row['orders'] ?></td>
                <td class="num"><?= $row['items'] ?></td>
                <td class="num">₱<?= number_format($row['revenue'], 2) ?></td>
                <td class="actions">
                  <a class="btn btn-small btn-ghost" href="<?= $link(['tab' => 'detail', 'status' => $s]) ?>">View rows →</a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr>
              <th>Total</th>
              <th class="num"><?= $placed ?></th>
              <th class="num"><?= array_sum(array_column($perStatus, 'items')) ?></th>
              <th class="num">₱<?= number_format($revenue, 2) ?></th>
              <th></th>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>
    <p class="tiny muted">Revenue counts Completed orders only; Pending/Preparing/Ready amounts are shown for reference.</p>
  </section>

  <section class="seller-section">
    <div class="panel-head"><h2 class="h2">By day</h2><span class="label">Completed · cancelled · placed</span></div>
    <div class="table-card">
      <?php if ($perDay === []): ?>
        <p class="table-empty">No orders in this range.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Day</th><th class="num">Placed</th><th class="num">Completed</th><th class="num">Cancelled</th><th class="num">Revenue</th><th class="actions"></th></tr></thead>
            <tbody>
              <?php foreach ($perDay as $row): ?>
                <tr>
                  <td><?= e(date('D, M j', strtotime((string) $row['day']))) ?></td>
                  <td class="num"><?= (int) $row['placed'] ?></td>
                  <td class="num"><?= (int) $row['completed'] ?></td>
                  <td class="num"><?= (int) $row['cancelled'] ?></td>
                  <td class="num">₱<?= number_format((float) $row['revenue'], 2) ?></td>
                  <td class="actions"><a class="btn btn-small btn-ghost" href="<?= $link(['tab' => 'detail', 'day' => (string) $row['day']]) ?>">Open →</a></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </section>

<?php else: ?>
  <section class="seller-section">
    <div class="panel-head">
      <h2 class="h2">
        Detailed rows
        <?php if ($detailStatus !== ''): ?> · <span class="pill <?= status_pill($detailStatus) ?>"><?= e($detailStatus) ?></span><?php endif; ?>
        <?php if ($detailDay !== ''): ?> · <?= e($detailDay) ?><?php endif; ?>
      </h2>
      <span class="label"><?= count($detailRows) ?> line(s)</span>
    </div>

    <?php if ($detailStatus !== '' || $detailDay !== ''): ?>
      <p><a class="link-button" href="<?= $link(['tab' => 'detail']) ?>">Clear filters</a></p>
    <?php endif; ?>

    <div class="table-card">
      <?php if ($detailRows === []): ?>
        <p class="table-empty">No matching rows.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Order</th><th>Buyer</th><th>Pickup</th><th>Item</th>
                <th class="num">Qty</th><th class="num">Unit</th><th class="num">Line</th><th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($detailRows as $row): ?>
                <tr>
                  <td><a href="<?= e($base) ?>/seller/order_receipt.php?order_id=<?= (int) $row['order_id'] ?>">#<?= (int) $row['order_id'] ?></a></td>
                  <td><?= e((string) $row['buyer_name']) ?></td>
                  <td><?= $row['pickup_time'] !== null ? e((string) $row['pickup_time']) : 'ASAP' ?></td>
                  <td><?= e((string) $row['item_name_snapshot']) ?></td>
                  <td class="num"><?= (int) $row['quantity'] ?></td>
                  <td class="num">₱<?= number_format((float) $row['unit_price'], 2) ?></td>
                  <td class="num">₱<?= number_format((float) $row['line_total'], 2) ?></td>
                  <td>
                    <span class="pill <?= status_pill((string) $row['order_status']) ?>"><?= e((string) $row['order_status']) ?></span>
                    <div class="tiny muted"><?= e((string) $row['payment_status']) ?></div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
    <p class="tiny muted">Rows are capped at 500 lines. Narrow the date range for a longer list.</p>
  </section>
<?php endif; ?>

<?php seller_foot(); ?>
