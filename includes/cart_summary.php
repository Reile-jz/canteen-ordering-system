<?php
/**
 * Shared order-summary card. Expects $lines, $count and $total from includes/cart.php.
 */
declare(strict_types=1);
?>
<aside class="summary-card" aria-label="Order summary">
  <p class="summary-head"><span class="mono">ORDER SUMMARY</span><span class="mono" data-cart-items-text><?= (int) $count ?> items</span></p>
  <ul class="summary-lines" data-summary-lines>
    <?php if ($lines === []): ?>
      <li class="none">Nothing added yet</li>
    <?php else: ?>
      <?php foreach ($lines as $line): ?>
        <li><span><?= (int) $line['quantity'] ?> × <?= e($line['item_name']) ?></span><span>₱<?= number_format((float) $line['line_total'], 2) ?></span></li>
      <?php endforeach; ?>
    <?php endif; ?>
  </ul>
  <dl class="totals">
    <div><dt>Subtotal</dt><dd data-cart-total>₱<?= number_format((float) $total, 2) ?></dd></div>
    <div><dt>Counter pickup</dt><dd class="mono">Free</dd></div>
    <div class="grand"><dt>Total due at pickup</dt><dd data-cart-total>₱<?= number_format((float) $total, 2) ?></dd></div>
  </dl>
  <p class="mono tiny">No delivery or service fee.</p>
</aside>
