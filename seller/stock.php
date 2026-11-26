<?php
declare(strict_types=1);
/**
 * Seller stock: the morning sweep. One form updates every dish's stock and
 * its "available today" switch (the buyer menu reads these two columns).
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/dbh.php';
require_once __DIR__ . '/../includes/seller_shell.php';

require_role('seller');

$base = defined('APP_BASE') ? APP_BASE : '';
$shopId = (int) current_user_shop_id();

$items = db_all(
    'SELECT i.item_id, i.item_name, i.price, i.stock, i.is_available_today, c.category_name
       FROM shop_items i
       LEFT JOIN categories c ON c.category_id = i.category_id AND c.shop_id = i.shop_id
      WHERE i.shop_id = ? AND i.is_active = 1
   ORDER BY c.display_order, c.category_name, i.item_name',
    [$shopId]
);

$available = 0;
$low = 0;
$out = 0;
foreach ($items as $item) {
    if ((int) $item['is_available_today'] === 1) {
        $available++;
        if ((int) $item['stock'] <= 5) {
            $low++;
        }
    }
    if ((int) $item['stock'] === 0) {
        $out++;
    }
}

seller_head('Stock', 'stock', 'Menu & stock', 'Today’s availability', 'This is the morning switchboard. Turn a dish off when it runs out, and set the stock the buyer menu may order.');
?>

<div class="stat-grid" style="margin-bottom:1.2rem">
  <div class="stat-card">
    <p class="stat-label">Dishes on menu</p>
    <p class="stat-value"><?= count($items) ?></p>
  </div>
  <div class="stat-card">
    <p class="stat-label">Available today</p>
    <p class="stat-value"><?= $available ?></p>
  </div>
  <div class="stat-card">
    <p class="stat-label">Low stock (≤ 5)</p>
    <p class="stat-value <?= $low > 0 ? '' : 'is-ink' ?>"><?= $low ?></p>
  </div>
  <div class="stat-card">
    <p class="stat-label">Out of stock</p>
    <p class="stat-value <?= $out > 0 ? '' : 'is-ink' ?>"><?= $out ?></p>
  </div>
</div>

<form method="post" action="<?= e($base) ?>/actions/seller_process.php">
  <?= csrf_field() ?>
  <input type="hidden" name="op" value="stock_bulk">
  <input type="hidden" name="back" value="stock.php">

  <div class="table-card">
    <?php if ($items === []): ?>
      <p class="table-empty">No dishes yet. Add them on the Menu page first.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Dish</th>
              <th>Category</th>
              <th class="num">Price</th>
              <th>Stock</th>
              <th>Available today</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($items as $item): ?>
            <?php $itemId = (int) $item['item_id']; ?>
            <tr>
              <td><strong><?= e((string) $item['item_name']) ?></strong></td>
              <td><?= e((string) ($item['category_name'] ?? 'Other')) ?></td>
              <td class="num">₱<?= number_format((float) $item['price'], 2) ?></td>
              <td>
                <input type="number" name="stock[<?= $itemId ?>]" value="<?= (int) $item['stock'] ?>" min="0" step="1"
                       style="width:96px;padding:6px 8px;border:1px solid var(--line-strong);border-radius:6px"
                       aria-label="Stock for <?= e((string) $item['item_name']) ?>">
              </td>
              <td>
                <label class="mini-form">
                  <input type="checkbox" name="available[]" value="<?= $itemId ?>" <?= (int) $item['is_available_today'] === 1 ? 'checked' : '' ?>>
                  Show on the buyer menu
                </label>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <?php if ($items !== []): ?>
    <div style="display:flex;gap:.6rem;flex-wrap:wrap;margin-top:1rem">
      <button class="btn btn-primary" type="submit">Save stock and availability</button>
      <a class="btn btn-ghost" href="<?= e($base) ?>/seller/stock.php">Reset</a>
    </div>
  <?php endif; ?>
</form>

<?php seller_foot(); ?>
