<?php /* Installer step: Owner account. */
$f = $S['owner_form'] ?? []; ?>
<h1>Owner account</h1>
<p>This is the main site administrator. The Owner's name is shown on the site's About page. There is exactly one Owner; ownership can be handed on later.</p>
<form method="post" class="stack">
  <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
  <label>Your name <input name="name" value="<?= e($f['name'] ?? ($S['agreement']['name'] ?? '')) ?>" required maxlength="120" autocomplete="name"></label>
  <label>Email <input type="email" name="email" value="<?= e($f['email'] ?? '') ?>" required maxlength="190" autocomplete="email"></label>
  <label>Password <input type="password" name="password" required minlength="12" maxlength="72" autocomplete="new-password"></label>
  <label>Password again <input type="password" name="confirm" required minlength="12" maxlength="72" autocomplete="new-password"></label>
  <p class="muted small">12 to 72 characters. You will set up two-step sign-in (an authenticator app or email codes) the first time you sign in.</p>
  <button class="btn primary">Continue</button>
</form>
