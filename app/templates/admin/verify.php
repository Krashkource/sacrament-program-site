<?php /** @var string $method @var string $mode */ ?>
<div class="panel narrow">
  <h1>Confirm it's you</h1>
  <form method="post" action="<?= e(admin_url('verify')) ?>" class="stack">
    <?= csrf_field() ?>
    <input type="hidden" name="mode" value="<?= e($mode) ?>">
    <?php if ($mode === 'recovery'): ?>
      <label>Recovery code <input name="code" autocomplete="off" required maxlength="20" placeholder="XXXXX-XXXXX" autofocus></label>
      <p class="muted small">Each recovery code works once.</p>
    <?php elseif ($method === 'totp'): ?>
      <label>6-digit code from your authenticator app <input name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,7}" required maxlength="7" autofocus></label>
    <?php else: ?>
      <label>6-digit code we emailed you <input name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,7}" required maxlength="7" autofocus></label>
      <p class="muted small">The code expires in 10 minutes.</p>
    <?php endif; ?>
    <button type="submit" class="btn primary">Sign in</button>
  </form>
  <div class="alt">
    <?php if ($mode !== 'recovery'): ?>
      <?php if ($method === 'email'): ?>
      <form method="post" action="<?= e(admin_url('verify/email')) ?>"><?= csrf_field() ?><button class="link" type="submit">Send a new code</button></form>
      <?php endif; ?>
      <a href="<?= e(admin_url('verify?mode=recovery')) ?>">Use a recovery code instead</a>
    <?php else: ?>
      <a href="<?= e(admin_url('verify')) ?>">Use my usual code instead</a>
    <?php endif; ?>
  </div>
</div>
