<?php
declare(strict_types=1);
/** Seller menu: add, edit and remove dishes (shop-scoped). */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/dbh.php';
require_once __DIR__ . '/../includes/seller_shell.php';

require_role('seller');

$base = defined('APP_BASE') ? APP_BASE : '';
$shopId = (int) current_user_shop_id();

$categories = db_all(
    'SELECT category_id, category_name FROM categories WHERE shop_id = ? AND is_active = 1 ORDER BY display_order, category_id',
    [$shopId]
);
$items = db_all(
    'SELECT i.item_id, i.category_id, i.item_name, i.description, i.price, i.stock, i.is_available_today,
            c.category_name
       FROM shop_items i
       LEFT JOIN categories c ON c.category_id = i.category_id AND c.shop_id = i.shop_id
      WHERE i.shop_id = ? AND i.is_active = 1
   ORDER BY c.display_order, c.category_name, i.item_name',
    [$shopId]
);

seller_head('Menu', 'menu', 'Menu', 'Manage your dishes', 'Add, edit or remove a dish. Stock and the Available-today switch live on the Stock page.');
?>

<div class="split">
  <section class="seller-section">
    <div class="panel-head">
      <h2 class="h2">Your menu</h2>
      <span class="label"><?= count($items) ?> active dishes</span>
    </div>

    <div class="table-card">
      <?php if ($items === []): ?>
        <p class="table-empty">No dishes yet. Add your first dish on the right.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table>
            <thead>
              <tr><th>Dish</th><th>Category</th><th class="num">Price</th><th>Today</th><th class="actions">Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($items as $item): ?>
              <?php $itemId = (int) $item['item_id']; ?>
              <tr>
                <td>
                  <strong><?= e((string) $item['item_name']) ?></strong>
                  <?php if ((string) ($item['description'] ?? '') !== ''): ?>
                    <div class="tiny muted"><?= e((string) $item['description']) ?></div>
                  <?php endif; ?>
                </td>
                <td><?= e((string) ($item['category_name'] ?? 'Other')) ?></td>
                <td class="num">₱<?= number_format((float) $item['price'], 2) ?></td>
                <td>
                  <?php if ((int) $item['is_available_today'] === 1): ?>
                    <span class="pill pill-ready">Available</span>
                  <?php else: ?>
                    <span class="pill pill-cancelled">Off</span>
                  <?php endif; ?>
                  <div class="tiny muted"><?= (int) $item['stock'] ?> in stock</div>
                </td>
                <td class="actions">
                  <form method="post" action="<?= e($base) ?>/actions/seller_process.php" onsubmit="return confirm('Remove this dish from the menu?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="op" value="item_delete">
                    <input type="hidden" name="item_id" value="<?= $itemId ?>">
                    <input type="hidden" name="back" value="menu.php">
                    <button class="btn btn-small btn-danger" type="submit">Remove</button>
                  </form>
                </td>
              </tr>
              <tr>
                <td colspan="5" style="background:var(--milk);padding:0">
                  <details style="padding:.6rem .9rem">
                    <summary style="cursor:pointer;color:var(--wine);font-weight:600;font-size:.88rem">Edit <?= e((string) $item['item_name']) ?></summary>
                    <form method="post" action="<?= e($base) ?>/actions/seller_process.php" style="display:grid;gap:.7rem;padding:.8rem 0 .4rem">
                      <?= csrf_field() ?>
                      <input type="hidden" name="op" value="item_update">
                      <input type="hidden" name="item_id" value="<?= $itemId ?>">
                      <input type="hidden" name="back" value="menu.php">
                      <div class="form-grid" style="display:grid;gap:.7rem;grid-template-columns:repeat(auto-fit,minmax(180px,1fr))">
                        <div class="field" style="margin:0">
                          <label for="name-<?= $itemId ?>">Dish name</label>
                          <input id="name-<?= $itemId ?>" name="item_name" type="text" maxlength="120" required value="<?= e((string) $item['item_name']) ?>">
                        </div>
                        <div class="field" style="margin:0">
                          <label for="cat-<?= $itemId ?>">Category</label>
                          <select id="cat-<?= $itemId ?>" name="category_id" required>
                            <?php foreach ($categories as $cat): ?>
                              <option value="<?= (int) $cat['category_id'] ?>" <?= (int) $cat['category_id'] === (int) $item['category_id'] ? 'selected' : '' ?>><?= e((string) $cat['category_name']) ?></option>
                            <?php endforeach; ?>
                          </select>
                        </div>
                        <div class="field" style="margin:0">
                          <label for="price-<?= $itemId ?>">Price (₱)</label>
                          <input id="price-<?= $itemId ?>" name="price" type="number" min="0" step="0.01" required value="<?= number_format((float) $item['price'], 2, '.', '') ?>">
                        </div>
                      </div>
                      <div class="field" style="margin:0">
                        <label for="desc-<?= $itemId ?>">Description (optional)</label>
                        <input id="desc-<?= $itemId ?>" name="description" type="text" maxlength="255" value="<?= e((string) ($item['description'] ?? '')) ?>">
                      </div>
                      <div><button class="btn btn-small" type="submit">Save changes</button></div>
                    </form>
                  </details>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <aside class="seller-section">
    <div class="panel">
      <div class="panel-head"><h2 class="h2">Add a dish</h2></div>
      <?php if ($categories === []): ?>
        <p class="notice notice-error">No categories exist for your shop yet. Run the database seed first.</p>
      <?php else: ?>
        <form method="post" action="<?= e($base) ?>/actions/seller_process.php">
          <?= csrf_field() ?>
          <input type="hidden" name="op" value="item_add">
          <input type="hidden" name="back" value="menu.php">
          <div class="field">
            <label for="new-name">Dish name</label>
            <input id="new-name" name="item_name" type="text" maxlength="120" required>
          </div>
          <div class="field">
            <label for="new-cat">Category</label>
            <select id="new-cat" name="category_id" required>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= (int) $cat['category_id'] ?>"><?= e((string) $cat['category_name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="new-price">Price (₱)</label>
            <input id="new-price" name="price" type="number" min="0" step="0.01" required>
          </div>
          <div class="field">
            <label for="new-desc">Description (optional)</label>
            <input id="new-desc" name="description" type="text" maxlength="255">
          </div>
          <div class="field">
            <label for="new-stock">Starting stock</label>
            <input id="new-stock" name="stock" type="number" min="0" step="1" value="0">
          </div>
          <label class="mini-form" style="margin-bottom:1rem">
            <input type="checkbox" name="is_available_today" value="1" checked> Available today
          </label>
          <button class="btn btn-primary btn-wide" type="submit">Add to menu</button>
        </form>
      <?php endif; ?>
    </div>
  </aside>
</div>

<?php seller_foot(); ?>
