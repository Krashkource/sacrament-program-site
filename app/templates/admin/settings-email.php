<?php
/** @var bool $hasPass @var bool $logOnly */
use SPM\Core\Settings;
$v = static fn (string $k): string => e(Settings::get($k));
$smtp = Settings::get('mail_method') === 'smtp';
?>
<h1>Settings</h1>
<?= partial('partials/settings-tabs', ['tab' => $tab]) ?>
<?php if ($logOnly): ?><div class="flash warn">Test mode: emails are written to storage/logs/mail.log instead of being sent (mail_log_only in config).</div><?php endif; ?>
<form method="post" action="<?= e(admin_url('settings/email')) ?>" class="panel stack" data-mail-form>
  <?= csrf_field() ?>
  <p class="muted small">Email is used for sign-in codes and new-account messages. Use your host's mail settings.</p>
  <fieldset class="row"><legend>Send email using</legend>
    <label class="check"><input type="radio" name="mail_method" value="php"<?= $smtp ? '' : ' checked' ?>> PHP mail (the host's built-in mail)</label>
    <label class="check"><input type="radio" name="mail_method" value="smtp"<?= $smtp ? ' checked' : '' ?>> An SMTP server</label>
  </fieldset>
  <div class="grid2">
    <label>From address <input type="email" name="mail_from" value="<?= $v('mail_from') ?>" maxlength="190" placeholder="programs@example.org"></label>
    <label>From name <input name="mail_from_name" value="<?= $v('mail_from_name') ?>" maxlength="120"></label>
  </div>
  <div class="grid2" data-smtp>
    <label>SMTP server <input name="smtp_host" value="<?= $v('smtp_host') ?>" maxlength="190" placeholder="mail.example.org"></label>
    <label>Port <input type="number" name="smtp_port" value="<?= $v('smtp_port') ?>" min="1" max="65535"></label>
    <label>Security <select name="smtp_secure">
      <?php foreach (['tls' => 'STARTTLS (usually port 587)', 'ssl' => 'SSL/TLS (usually port 465)', 'none' => 'None (not recommended)'] as $k => $l): ?><option value="<?= $k ?>"<?= Settings::get('smtp_secure') === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
    </select></label>
    <label>Username <input name="smtp_user" value="<?= $v('smtp_user') ?>" maxlength="190" autocomplete="off"></label>
    <label>Password <input type="password" name="smtp_pass" autocomplete="new-password" placeholder="<?= $hasPass ? 'Saved — leave empty to keep it' : '' ?>"></label>
    <?php if ($hasPass): ?><label class="check"><input type="checkbox" name="clear_pass" value="1"> Remove the saved password</label><?php endif; ?>
  </div>
  <p class="muted small">The password is stored encrypted and is never shown again.</p>
  <div class="row"><button class="btn primary">Save</button></div>
</form>
<form method="post" action="<?= e(admin_url('settings/email/test')) ?>" class="panel row">
  <?= csrf_field() ?>
  <span>Status: <?= Settings::bool('mail_tested') ? '<strong>tested and working</strong>' : '<strong>not tested yet</strong>' ?></span>
  <button class="btn">Send a test email to me</button>
</form>
