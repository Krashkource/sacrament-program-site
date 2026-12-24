<?php /* Installer step: database connection. */
$f = $S['db_form'] ?? []; ?>
<h1>Database</h1>
<p>Create an empty MariaDB (12.3 LTS recommended) or MySQL (8.4 LTS) database and a user for it in your hosting panel, then enter the details here. Use a strong, unique password.</p>
<form method="post" class="stack">
  <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
  <?php if ($dev): ?><label>Driver <select name="driver"><option value="mysql">MariaDB / MySQL</option><option value="sqlite"<?= ($f['driver'] ?? '') === 'sqlite' ? ' selected' : '' ?>>SQLite (developer mode only)</option></select></label><?php endif; ?>
  <div class="grid2">
    <label>Host <input name="host" value="<?= e($f['host'] ?? 'localhost') ?>" maxlength="190"></label>
    <label>Port <input type="number" name="port" value="<?= e((string) ($f['port'] ?? 3306)) ?>" min="1" max="65535"></label>
    <label>Database name <input name="name" value="<?= e($f['name'] ?? '') ?>" maxlength="64" autocomplete="off"></label>
    <label>Database user <input name="user" value="<?= e($f['user'] ?? '') ?>" maxlength="80" autocomplete="off"></label>
    <label class="full">Database password <input type="password" name="pass" autocomplete="new-password"></label>
  </div>
  <p class="muted small">The password is saved only in <code>config/config.php</code>, which is never served to visitors.</p>
  <?php if (!empty($S['db_leftover'])): ?>
  <label class="check"><input type="checkbox" name="cleanup" value="1"> Remove the leftover tables from the earlier attempt (they hold no accounts, settings or programs)</label>
  <?php endif; ?>
  <button class="btn primary">Test and continue</button>
</form>
