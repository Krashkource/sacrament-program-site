<?php /** @var list<array> $checks */
$labels = ['ok' => 'OK', 'warn' => 'Check', 'fail' => 'Must fix']; ?>
<h1>Server check</h1>
<p>This software needs a security-supported version of PHP and of the database. Older versions are refused because they no longer receive security fixes.</p>
<table class="tbl checks">
  <?php foreach ($checks as $c): ?>
  <tr class="<?= e($c['status']) ?>"><td class="nowrap"><span class="badge <?= $c['status'] === 'ok' ? 'published' : ($c['status'] === 'warn' ? 'review' : 'fail') ?>"><?= e($labels[$c['status']]) ?></span></td>
    <td><strong><?= e($c['label']) ?></strong><br><span class="small"><?= e($c['message']) ?></span></td></tr>
  <?php endforeach; ?>
</table>
<form method="post" class="row" style="margin-top:1rem">
  <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
  <a class="btn" href="setup.php?step=checks">Check again</a>
  <button class="btn primary">Continue</button>
</form>
