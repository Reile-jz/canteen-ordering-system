<?php
/**
 * One menu item card for buyer/shop_menu.php.
 * Expects: $item, $shopId, $isOpen, $cartElsewhere, $cartItems, $base.
 */
declare(strict_types=1);

$itemId = (int) $item['item_id'];
$stock = (int) $item['stock'];
$isToday = (int) $item['is_available_today'] === 1;
$soldOut = !$isToday || $stock <= 0;
$canAdd = !$soldOut && $isOpen && !$cartElsewhere;
$imgPath = (string) ($item['image_path'] ?? '');
$img = $imgPath !== '' ? $imgPath : 'assets/default-dish.svg';
$inCart = (int) ($cartItems[$itemId] ?? 0);
?>
<article class="item <?= $soldOut ? 'is-sold-out' : '' ?>">
  <img class="item-img" src="<?= e($base) ?>/<?= e($img) ?>" alt="" loading="lazy" />
  <div class="item-body">
    <h3><?= e((string) $item['item_name']) ?></h3>
    <?php if ((string) ($item['description'] ?? '') !== ''): ?><p class="desc"><?= e((string) $item['description']) ?></p><?php endif; ?>
    <p class="price">₱<?= number_format((float) $item['price'], 2) ?></p>
  </div>
  <div class="item-foot">
    <span class="meta">
      <?php if (!$isToday): ?>
        Not available today
      <?php elseif ($stock <= 0): ?>
        Sold out
      <?php else: ?>
        Stock: <?= $stock ?>
      <?php endif; ?>
      · 1 serving
      <?php if ($inCart > 0): ?> · <?= $inCart ?> in cart<?php endif; ?>
    </span>
    <div class="control">
      <?php if (!$isOpen): ?>
        <button class="btn btn-ghost" type="button" disabled>Shop closed</button>
      <?php elseif ($soldOut): ?>
        <button class="btn btn-ghost" type="button" disabled>Sold out</button>
      <?php elseif ($cartElsewhere): ?>
        <button class="btn btn-ghost" type="button" disabled>Clear cart first</button>
      <?php else: ?>
        <form method="post" action="<?= e($base) ?>/actions/cart_process.php">
          <?= csrf_field() ?>
          <input type="hidden" name="op" value="add">
          <input type="hidden" name="item_id" value="<?= $itemId ?>">
          <input type="hidden" name="shop_id" value="<?= $shopId ?>">
          <button class="btn btn-ghost" type="submit" aria-label="Add <?= e((string) $item['item_name']) ?> to your cart">+ Add</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</article>
