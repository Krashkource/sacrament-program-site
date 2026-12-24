<?php /* Admin sign-in form. */
use SPM\Core\Settings; ?>
<div class="panel narrow">
  <h1>Sign in</h1>
  <p class="muted"><?= e(Settings::get('site_title')) ?></p>
  <form method="post" action="<?= e(admin_url('login')) ?>" class="stack">
    <?= csrf_field() ?>
    <label>Email <input type="email" name="email" autocomplete="username" required autofocus maxlength="190"></label>
    <label>Password <input type="password" name="password" autocomplete="current-password" required maxlength="200"></label>
    <button type="submit" class="btn primary">Continue</button>
  </form>
  <p class="muted small">Forgot your password or lost your phone? Ask an Administrator or the Owner to reset your account.</p>
</div>
