<?php
/** @var array $target @var bool $canManage @var array $assignable @var bool $canTransfer @var ?string $temp @var int $remaining */
use SPM\Auth\Roles;
?>
<p><a href="<?= e(admin_url('users')) ?>">&larr; Accounts</a></p>
<h1><?= e($target['name']) ?></h1>
<?php if ($temp): ?>
  <div class="flash info">Temporary password (shown once, works for 7 days): <code class="key"><?= e($temp) ?></code></div>
<?php endif; ?>
<?php if ($canManage): ?>
<div class="grid2">
<section class="panel">
  <h2>Details</h2>
  <form method="post" action="<?= e(admin_url('users/' . $target['id'])) ?>" class="stack">
    <?= csrf_field() ?>
    <label>Name <input name="name" value="<?= e($target['name']) ?>" required maxlength="120"></label>
    <label>Email <input type="email" name="email" value="<?= e($target['email']) ?>" required maxlength="190"></label>
    <label>Level <select name="level"><?php foreach ($assignable as $lvl => $name): ?><option value="<?= $lvl ?>"<?= $lvl === (int) $target['level'] ? ' selected' : '' ?>><?= e($name) ?></option><?php endforeach; ?></select></label>
    <label class="check"><input type="checkbox" name="active" value="1"<?= (int) $target['active'] ? ' checked' : '' ?>> Account is active (unchecked = cannot sign in)</label>
    <button class="btn primary">Save</button>
  </form>
</section>
<section class="panel">
  <h2>Sign-in help</h2>
  <p>Two-step sign-in: <strong><?= $target['mfa_confirmed_at'] ? ($target['mfa_method'] === 'totp' ? 'Authenticator app' : 'Email code') : 'not set up yet' ?></strong>
    <?php if ($target['mfa_confirmed_at']): ?>(<?= $remaining ?> recovery codes left)<?php endif; ?></p>
  <form method="post" action="<?= e(admin_url('users/' . $target['id'] . '/reset-password')) ?>"><?= csrf_field() ?>
    <button class="btn" data-confirm="Give <?= e($target['name']) ?> a new temporary password? Their current password stops working.">Reset password</button></form>
  <form method="post" action="<?= e(admin_url('users/' . $target['id'] . '/reset-mfa')) ?>"><?= csrf_field() ?>
    <button class="btn" data-confirm="Reset two-step sign-in for <?= e($target['name']) ?>? They will set it up again at their next sign-in.">Reset two-step sign-in</button></form>
  <p class="muted small">Only reset two-step sign-in after confirming the request with the person directly (in person or by phone).</p>
</section>
</div>
<?php endif; ?>
<?php if ($canTransfer): ?>
<section class="panel danger-zone">
  <h2>Transfer ownership</h2>
  <p>Make <?= e($target['name']) ?> the Owner. You will become an Administrator. The Owner's name is shown on the About page.</p>
  <form method="post" action="<?= e(admin_url('users/' . $target['id'] . '/transfer')) ?>" class="row">
    <?= csrf_field() ?>
    <label>Your password <input type="password" name="password" required autocomplete="current-password"></label>
    <button class="btn danger" data-confirm="Transfer ownership to <?= e($target['name']) ?>? This cannot be undone by you.">Transfer ownership</button>
  </form>
</section>
<?php endif; ?>
<?php if (!$canManage && !$canTransfer): ?><p class="muted">You cannot change this account.</p><?php endif; ?>
