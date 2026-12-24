<?php /* Installer step: agreement. */
use SPM\Install\Agreement; ?>
<h1>Before you install</h1>
<p>Please read and accept these terms. Installation cannot continue without them.</p>
<div class="agreement">
  <?php foreach (Agreement::clauses() as [$h, $t]): ?>
    <h2><?= e($h) ?></h2><p><?= e($t) ?></p>
  <?php endforeach; ?>
</div>
<form method="post" class="stack">
  <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
  <label class="check"><input type="checkbox" name="agree" value="1" required> I have read these terms and I agree to them.</label>
  <label>Your full name <input name="name" required maxlength="120" autocomplete="name"></label>
  <p class="muted small">Your acceptance (name, date and the version of these terms) is recorded in the database.</p>
  <button class="btn primary">I agree — continue</button>
</form>
