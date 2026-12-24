<?php
/**
 * Admin layout. @var string $title @var string $content @var ?array $user @var array $flash @var bool $bare @var string $nav
 */
use SPM\Auth\Auth;
use SPM\Auth\Roles;
use SPM\Core\Settings;
$nav ??= '';
$bare ??= false;
$flash ??= [];
$user ??= null;
$links = [
    ['dashboard', '', 'Dashboard', null],
    ['programs', 'programs', 'Programs', 'programs.edit'],
    ['missionaries', 'missionaries', 'Missionaries', 'people.manage'],
    ['leadership', 'leadership', 'Leadership', 'people.manage'],
    ['qr', 'qr', 'QR code', 'qr.export'],
    ['users', 'users', 'Accounts', 'users.manage'],
    ['settings', 'settings', 'Settings', 'settings.site'],
    ['audit', 'audit', 'Activity', 'audit.view'],
];
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="referrer" content="same-origin">
<title><?= e($title) ?> · Admin</title>
<link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
<?php if (!empty($quill)): ?><link rel="stylesheet" href="<?= e(asset('vendor/quill-2.0.3/quill.snow.css')) ?>"><?php endif; ?>
<link rel="icon" href="<?= e(asset('img/icon.svg')) ?>" type="image/svg+xml">
</head>
<body class="<?= $bare ? 'bare' : '' ?>"<?php if (!$bare && $user): ?> data-ping="<?= e(admin_url('programs/check-date')) ?>"<?php endif; ?>>
<?php if (!$bare && $user): ?>
<header class="top">
  <div class="brand"><a href="<?= e(admin_url()) ?>"><?= e(Settings::get('site_title')) ?></a></div>
  <button type="button" class="menu-toggle" aria-expanded="false" aria-controls="mainnav">Menu</button>
  <nav id="mainnav" class="mainnav" aria-label="Admin">
    <?php foreach ($links as [$key, $path, $label, $perm]): if ($perm !== null && !Auth::can($perm)) { continue; } ?>
      <a href="<?= e(admin_url($path)) ?>"<?= $nav === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="who">
    <a href="<?= e(admin_url('account')) ?>"<?= $nav === 'account' ? ' aria-current="page"' : '' ?>><?= e($user['name']) ?></a>
    <span class="lvl"><?= e(Roles::name((int) $user['level'])) ?></span>
    <a href="<?= e(url('/')) ?>" target="_blank" rel="noopener">View site</a>
    <form method="post" action="<?= e(admin_url('logout')) ?>"><?= csrf_field() ?><button type="submit" class="link">Sign out</button></form>
  </div>
</header>
<?php endif; ?>
<main class="<?= $bare ? 'card-page' : 'content' ?>">
  <?php foreach ($flash as [$type, $msg]): ?>
    <div class="flash <?= e($type) ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>"><?= e($msg) ?></div>
  <?php endforeach; ?>
  <?= $content ?>
</main>
<?php if (!$bare): ?>
<footer class="foot"><?= e(SPM_NAME) ?> <?= e(SPM_VERSION) ?> · PolyForm Noncommercial 1.0.0 · Not an official Church website</footer>
<?php endif; ?>
<?php if (!empty($quill)): ?><script src="<?= e(asset('vendor/quill-2.0.3/quill.js')) ?>"></script><?php endif; ?>
<script src="<?= e(asset('js/admin.js')) ?>"></script>
</body>
</html>
