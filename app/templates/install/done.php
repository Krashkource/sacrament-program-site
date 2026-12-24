<?php /** @var string $adminUrl @var list<string> $report */ ?>
<h1>Installed</h1>
<div class="flash ok">The site is ready and the installer is now locked.</div>
<p>Your admin address (bookmark it — it is not linked anywhere):</p>
<p><code class="key" style="font-size:1.05rem"><?= e($adminUrl) ?></code></p>
<?php if ($report): ?><ul><?php foreach ($report as $r): ?><li><?= e($r) ?></li><?php endforeach; ?></ul><?php endif; ?>
<h2>Next steps</h2>
<ol>
  <li>Sign in at the admin address and set up two-step sign-in.</li>
  <li>Delete <code>public/setup.php</code> from the server (it is locked, but removing it is tidier).</li>
  <li>In Settings → Email, choose PHP mail or SMTP and send a test email.</li>
  <li>Add accounts for the bishopric and program helpers.</li>
</ol>
<p><a class="btn primary" href="<?= e($adminUrl) ?>">Go to the admin area</a></p>
