<?php /** @var ?string $method @var string $email @var ?string $qr @var ?string $secret */ ?>
<div class="panel narrow">
  <h1>Set up two-step sign-in</h1>
  <?php if ($method === null): ?>
    <p>Every account needs a second step when signing in. Choose one:</p>
    <div class="choices">
      <a class="choice" href="<?= e(admin_url('mfa-setup?method=totp')) ?>"><strong>Authenticator app</strong><span>Recommended. Use an app such as Google Authenticator, Microsoft Authenticator or 1Password.</span></a>
      <a class="choice" href="<?= e(admin_url('mfa-setup?method=email')) ?>"><strong>Email code</strong><span>We email a 6-digit code to <?= e($email) ?> each time you sign in.</span></a>
    </div>
  <?php elseif ($method === 'totp'): ?>
    <ol class="steps">
      <li>Open your authenticator app and add an account.</li>
      <li>Scan this code:<div class="qr-box"><?= $qr ?></div>
        <details><summary>Can't scan it? Enter this key instead</summary><code class="key"><?= e($secret) ?></code></details></li>
      <li>Type the 6-digit code the app shows:</li>
    </ol>
    <form method="post" action="<?= e(admin_url('mfa-setup')) ?>" class="stack">
      <?= csrf_field() ?><input type="hidden" name="method" value="totp">
      <input name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,7}" required maxlength="7" aria-label="6-digit code">
      <button type="submit" class="btn primary">Confirm</button>
    </form>
    <p class="small"><a href="<?= e(admin_url('mfa-setup')) ?>">Choose a different method</a></p>
  <?php else: ?>
    <p>We sent a 6-digit code to <strong><?= e($email) ?></strong>. Enter it to confirm.</p>
    <form method="post" action="<?= e(admin_url('mfa-setup')) ?>" class="stack">
      <?= csrf_field() ?><input type="hidden" name="method" value="email">
      <input name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,7}" required maxlength="7" aria-label="6-digit code" autofocus>
      <button type="submit" class="btn primary">Confirm</button>
    </form>
    <form method="post" action="<?= e(admin_url('mfa-setup')) ?>" class="alt"><?= csrf_field() ?><input type="hidden" name="method" value="email"><input type="hidden" name="resend" value="1"><button class="link">Send a new code</button></form>
    <p class="small"><a href="<?= e(admin_url('mfa-setup')) ?>">Choose a different method</a></p>
  <?php endif; ?>
</div>
