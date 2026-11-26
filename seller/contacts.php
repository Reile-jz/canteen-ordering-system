<?php
declare(strict_types=1);
/** Seller inbox: inquiries sent to this shop. */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/dbh.php';
require_once __DIR__ . '/../includes/seller_shell.php';

require_role('seller');

$base = defined('APP_BASE') ? APP_BASE : '';
$shopId = (int) current_user_shop_id();

$messages = db_all(
    'SELECT contact_id, sender_name, sender_email, subject, message, created_at
       FROM contact_messages
      WHERE shop_id = ?
   ORDER BY contact_id DESC
      LIMIT 200',
    [$shopId]
);

seller_head('Inbox', 'inbox', 'Inquiries', 'Buyer messages', 'Everything sent through the contact form on your shop page.');
?>

<div class="seller-section">
  <div class="panel-head">
    <h2 class="h2">Inbox</h2>
    <span class="label"><?= count($messages) ?> message(s)</span>
  </div>

  <?php if ($messages === []): ?>
    <p class="notice notice-info">No inquiries yet. Messages sent from your shop page appear here.</p>
  <?php else: ?>
    <?php foreach ($messages as $m): ?>
      <article class="panel" style="margin-bottom:1rem">
        <div class="panel-head" style="margin-bottom:.4rem">
          <h3 class="h2" style="font-size:1.2rem"><?= e((string) ($m['subject'] ?? '') !== '' ? (string) $m['subject'] : '(no subject)') ?></h3>
          <span class="label"><?= e((string) $m['created_at']) ?></span>
        </div>
        <p class="tiny muted" style="margin:0 0 .6rem">
          <?= e((string) $m['sender_name']) ?> ·
          <a href="mailto:<?= e((string) $m['sender_email']) ?>"><?= e((string) $m['sender_email']) ?></a>
        </p>
        <p style="margin:0;white-space:pre-line"><?= e((string) $m['message']) ?></p>
      </article>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<?php seller_foot(); ?>
