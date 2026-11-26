<?php
/**
 * Navbar login popup. Public pages stay public; login is only demanded at
 * checkout. Degrades to the standalone auth page without JavaScript.
 *
 * Expects includes/auth.php and $base. Safe to include on any page.
 */
declare(strict_types=1);

if (current_user_role() !== null) {
    return;
}
$base = defined('APP_BASE') ? APP_BASE : '';
$authUrl = e($base) . '/actions/auth_process.php';
?>
<dialog class="auth-dialog" id="login-dialog" aria-labelledby="login-dialog-title">
  <div class="auth-dialog-head">
    <h2 id="login-dialog-title">Welcome back</h2>
    <button type="button" class="auth-close" id="login-close" aria-label="Close">&times;</button>
  </div>
  <div class="auth-tabs" role="tablist">
    <button type="button" class="auth-tab is-active" data-panel="panel-login" role="tab" aria-selected="true">Log in</button>
    <button type="button" class="auth-tab" data-panel="panel-signup" role="tab" aria-selected="false">Sign up</button>
  </div>

  <form class="auth-panel" id="panel-login" method="post" action="<?= $authUrl ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="login">
    <div class="field">
      <label for="dialog-email">Email</label>
      <input id="dialog-email" name="email" type="email" maxlength="150" autocomplete="email" required>
    </div>
    <div class="field">
      <label for="dialog-password">Password</label>
      <input id="dialog-password" name="password" type="password" autocomplete="current-password" required>
    </div>
    <button class="btn btn-block" type="submit">Log in</button>
  </form>

  <form class="auth-panel" id="panel-signup" method="post" action="<?= $authUrl ?>" hidden>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="signup">
    <div class="field">
      <label for="dialog-name">Full name</label>
      <input id="dialog-name" name="full_name" type="text" maxlength="100" autocomplete="name" required>
    </div>
    <div class="field">
      <label for="dialog-signup-email">Email</label>
      <input id="dialog-signup-email" name="email" type="email" maxlength="150" autocomplete="email" required>
    </div>
    <div class="field">
      <label for="dialog-signup-password">Password</label>
      <input id="dialog-signup-password" name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password" required>
    </div>
    <button class="btn btn-block" type="submit">Create account</button>
  </form>

  <p class="muted small">Buyers may sign up here. Seller accounts are issued by the system administrator.</p>
</dialog>

<script>
(function () {
  var dialog = document.getElementById('login-dialog');
  if (!dialog) { return; }
  if (typeof dialog.showModal !== 'function') { return; }

  function openDialog(event) {
    if (event) { event.preventDefault(); }
    dialog.showModal();
    var first = dialog.querySelector('.auth-panel:not([hidden]) input');
    if (first) { first.focus(); }
  }

  document.querySelectorAll('[data-open-login]').forEach(function (el) {
    el.addEventListener('click', openDialog);
  });

  var close = document.getElementById('login-close');
  if (close) { close.addEventListener('click', function () { dialog.close(); }); }
  dialog.addEventListener('click', function (event) {
    if (event.target === dialog) { dialog.close(); }
  });
  dialog.querySelectorAll('.auth-tab').forEach(function (tab) {
    tab.addEventListener('click', function () {
      dialog.querySelectorAll('.auth-tab').forEach(function (t) {
        var active = t === tab;
        t.classList.toggle('is-active', active);
        t.setAttribute('aria-selected', active ? 'true' : 'false');
      });
      dialog.querySelectorAll('.auth-panel').forEach(function (panel) {
        panel.hidden = panel.id !== tab.dataset.panel;
      });
    });
  });
})();
</script>
