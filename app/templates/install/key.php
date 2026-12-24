<?php /* Installer step: setup key. */ ?>
<h1>Setup key</h1>
<p>To prove you manage this website's files, open this file with your host's file manager (or FTP) and copy the key inside it:</p>
<p><code>storage/setup-key.txt</code></p>
<p class="muted small">This stops anyone else who finds the installer from setting up your site first. The file is deleted when installation finishes.</p>
<form method="post" class="stack">
  <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
  <label>Setup key <input name="key" required maxlength="40" autocomplete="off" placeholder="XXXX-XXXX-XXXX-XXXX"></label>
  <button class="btn primary">Continue</button>
</form>
