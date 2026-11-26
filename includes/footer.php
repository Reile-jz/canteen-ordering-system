<?php
/**
 * Shared footer.
 */
declare(strict_types=1);

$base = defined('APP_BASE') ? APP_BASE : '';
?>
<footer class="footer">
  <div class="footer-inner">
    <p><strong>C.O.S.T.</strong> — Canteen Ordering System and Tracker</p>
    <p>Quezon City University</p>
    <nav class="footer-links">
      <a href="<?= e($base) ?>/buyer/about.php">About</a>
      <a href="<?= e($base) ?>/buyer/contacts.php">Contacts</a>
    </nav>
    <p class="footer-note">For current shop hours and available items, see the Shop Menu.</p>
  </div>
</footer>
</body>
</html>
