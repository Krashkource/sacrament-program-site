<?php /* Installer step: confirm and install. */
$site = $S['site'] ?? []; ?>
<h1>Ready to install</h1>
<table class="tbl">
  <tr><td>Agreement accepted by</td><td><?= e($S['agreement']['name'] ?? '') ?></td></tr>
  <tr><td>Database</td><td><?= e(($S['db']['driver'] ?? '') === 'sqlite' ? 'SQLite (developer)' : (($S['db']['name'] ?? '') . ' on ' . ($S['db']['host'] ?? ''))) ?></td></tr>
  <tr><td>Ward</td><td><?= e($site['ward_name'] ?? '') ?></td></tr>
  <tr><td>Owner</td><td><?= e(($S['owner']['name'] ?? '') . ' — ' . ($S['owner']['email'] ?? '')) ?></td></tr>
  <tr><td>Admin address</td><td><code><?= e($S['admin_path'] ?? '') ?></code></td></tr>
  <tr><td>Imports</td><td><?= !empty($S['import']['csv']) ? 'Missionaries CSV. ' : '' ?><?= !empty($S['import']['folder']) ? 'PDF folder. ' : '' ?><?= empty($S['import']['csv']) && empty($S['import']['folder']) ? 'None' : '' ?></td></tr>
</table>
<form method="post" class="row" style="margin-top:1rem">
  <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
  <button class="btn primary">Install now</button>
</form>
