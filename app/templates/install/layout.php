<?php /** @var string $content @var ?string $step @var ?array $steps @var ?array $errors */ ?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Install · <?= e(SPM_NAME) ?></title>
<link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body class="bare">
<main class="card-page">
  <div class="panel" style="max-width:46rem;margin:0 auto">
    <p class="muted small"><?= e(SPM_NAME) ?> <?= e(SPM_VERSION) ?> · Installer</p>
    <?php if (!empty($steps)): ?>
    <ol class="install-steps">
      <?php $past = true; foreach ($steps as $k => $label): if ($k === $step) { $past = false; } ?>
        <li class="<?= $k === $step ? 'now' : ($past ? 'done' : '') ?>"><?= e($label) ?></li>
      <?php endforeach; ?>
    </ol>
    <?php endif; ?>
    <?php if (!empty($dev)): ?><div class="flash warn">Developer mode (PHP built-in server on localhost). Never use this on a real host.</div><?php endif; ?>
    <?php foreach ($errors ?? [] as $err): ?><div class="flash error" role="alert"><?= e($err) ?></div><?php endforeach; ?>
    <?= $content ?>
  </div>
</main>
</body>
</html>
