<?php use SPM\Auth\Auth; /** @var array $user @var int $remaining @var bool $mustChange */ ?>
<h1>My account</h1>
<?php if ($mustChange): ?><div class="flash warn">You signed in with a temporary password. Choose a new password to continue.</div><?php endif; ?>
<div class="grid2">
  <section class="panel">
    <h2>Password</h2>
    <form method="post" action="<?= e(admin_url('account/password')) ?>" class="stack">
      <?= csrf_field() ?>
      <label>Current password <input type="password" name="current" autocomplete="current-password" required></label>
      <label>New password <input type="password" name="new" autocomplete="new-password" required minlength="12" maxlength="72"></label>
      <label>New password again <input type="password" name="confirm" autocomplete="new-password" required minlength="12" maxlength="72"></label>
      <p class="muted small">12 to 72 characters. A short phrase of unrelated words works well.</p>
      <button class="btn primary">Change password</button>
    </form>
  </section>
  <?php if (!$mustChange): ?>
  <section class="panel">
    <h2>Name</h2>
    <form method="post" action="<?= e(admin_url('account/name')) ?>" class="stack">
      <?= csrf_field() ?>
      <label>Your name <input name="name" value="<?= e($user['name']) ?>" required maxlength="120"></label>
      <?php if (!Auth::can('ownership.transfer')): ?><p class="muted small">Email: <?= e($user['email']) ?> (an Administrator can change it).</p><?php endif; ?>
      <button class="btn">Save name</button>
    </form>
    <?php if (Auth::can('ownership.transfer')): ?>
    <h2>Email</h2>
    <form method="post" action="<?= e(admin_url('account/email')) ?>" class="stack">
      <?= csrf_field() ?>
      <label>Sign-in email <input type="email" name="email" value="<?= e($user['email']) ?>" required maxlength="190"></label>
      <label>Your password <input type="password" name="password" autocomplete="current-password" required></label>
      <?php if ($user['mfa_method'] !== 'totp'): ?><p class="muted small">You will set up two-step sign-in again right away, to check the new address works.</p><?php endif; ?>
      <button class="btn">Change email</button>
    </form>
    <?php endif; ?>
    <h2>Two-step sign-in</h2>
    <p>Method: <strong><?= $user['mfa_method'] === 'totp' ? 'Authenticator app' : 'Email code' ?></strong>. Recovery codes left: <strong><?= $remaining ?></strong>.</p>
    <form method="post" action="<?= e(admin_url('account/recovery')) ?>" class="stack">
      <?= csrf_field() ?>
      <label>Your password <input type="password" name="password" autocomplete="current-password" required></label>
      <div class="row">
        <button class="btn">Make new recovery codes</button>
        <button class="btn" formaction="<?= e(admin_url('account/mfa-reset')) ?>" data-confirm="Switch your two-step sign-in method now? You will set it up again right away.">Change method</button>
      </div>
    </form>
  </section>
  <?php endif; ?>
</div>
