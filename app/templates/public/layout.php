<?php
/**
 * Public page layout: random (or chosen) background, frosted panel, pinned footer.
 * @var string $title @var string $content @var bool $noindex @var ?array $bg @var string $nav
 */
use SPM\Core\Settings;
use SPM\Domain\Backgrounds;
use SPM\Domain\Leadership;

$bgs = Backgrounds::enabled();
$bgRow = $bg ?? ($bgs ? $bgs[random_int(0, count($bgs) - 1)] : null);
$siteTitle = Settings::get('site_title');
$nav ??= '';
$mapUrl = Settings::mapUrl();
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php if (!empty($noindex)): ?><meta name="robots" content="noindex, nofollow"><?php endif; ?>
<title><?= e($title === $siteTitle ? $siteTitle : $title . ' · ' . $siteTitle) ?></title>
<link rel="stylesheet" href="<?= e(asset('css/site.css')) ?>">
<link rel="icon" href="<?= e(asset('img/icon.svg')) ?>" type="image/svg+xml">
</head>
<body<?php if ($bgRow): ?> style="--bg-wide:url('<?= e(Backgrounds::url($bgRow)) ?>');--bg-tall:url('<?= e(Backgrounds::url($bgRow, true)) ?>');--bg-pos:<?= e(Backgrounds::framing($bgRow)[0]) ?>;--bg-size:<?= e(Backgrounds::framing($bgRow)[1]) ?>"<?php endif; ?>>
<a class="skip" href="#main">Skip to content</a>
<header class="site-head">
  <h1 class="site-title"><a href="<?= e(url('/')) ?>"><?= e($siteTitle) ?></a></h1>
  <nav class="site-nav" aria-label="Main">
    <a class="btn<?= $nav === 'programs' ? ' on' : '' ?>" href="<?= e(url('/?list')) ?>"><span class="long">All Sacrament Programs</span><span class="short">Programs</span></a>
    <?php if (\SPM\Domain\Missionaries::isVisible()): ?>
    <a class="btn<?= $nav === 'missionaries' ? ' on' : '' ?>" href="<?= e(url('/missionaries')) ?>"><span class="long"><?= e(\SPM\Domain\Missionaries::title()) ?></span><span class="short">Missionaries</span></a>
    <?php endif; ?>
    <?php if (Leadership::isVisible()): ?>
    <a class="btn<?= $nav === 'leadership' ? ' on' : '' ?>" href="<?= e(url('/leadership')) ?>"><span class="long"><?= e(Leadership::title()) ?></span><span class="short">Leadership</span></a>
    <?php endif; ?>
  </nav>
</header>
<main id="main" class="site-main">
<?= $content ?>
</main>
<footer class="site-foot">
  <div class="foot-line">
    <span><?= e(Settings::get('meeting_time')) ?></span>
    <?php if (Settings::get('address') !== ''): ?>
      <span class="dot" aria-hidden="true">·</span>
      <a href="<?= e($mapUrl) ?>" target="_blank" rel="noopener"><?= e(Settings::get('address')) ?></a>
    <?php endif; ?>
  </div>
  <p class="disclaimer"><?= str_replace('ChurchofJesusChrist.org', '<a href="https://www.churchofjesuschrist.org" target="_blank" rel="noopener">ChurchofJesusChrist.org</a>', e(Settings::disclaimer())) ?>
    <a class="about-link" href="<?= e(url('/about')) ?>">About this site</a></p>
</footer>
<script src="<?= e(asset('js/site.js')) ?>"></script>
</body>
</html>
