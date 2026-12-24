<?php /** @var list<string> $codes */ ?>
<div class="panel narrow">
  <h1>Save your recovery codes</h1>
  <p>If you lose your phone or can't get email, each of these codes lets you sign in once. Print them or keep them somewhere safe. <strong>They will not be shown again.</strong></p>
  <ul class="codes"><?php foreach ($codes as $c): ?><li><code><?= e($c) ?></code></li><?php endforeach; ?></ul>
  <div class="row"><button type="button" class="btn" data-print>Print</button><button type="button" class="btn" data-copy="<?= e(implode("\n", $codes)) ?>">Copy</button>
  <a class="btn primary" href="<?= e(admin_url()) ?>">I've saved them</a></div>
</div>
