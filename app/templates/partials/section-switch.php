<?php
/**
 * On/off switch for a public section, shown at the top of its admin page.
 * @var string $section "missionaries" or "leadership" @var bool $hasEntries
 */
use SPM\Auth\Auth;
use SPM\Core\Settings;
$on = Settings::bool('show_' . $section);
$state = !$on ? ['off', 'Turned off — not shown on the public site.']
    : ($hasEntries ? ['live', 'Shown on the public site.'] : ['waiting', 'Turned on, but hidden on the public site until ' . ($section === 'missionaries' ? 'a missionary is serving' : 'a name is entered') . '.']);
?>
<div class="section-switch <?= e($state[0]) ?>">
  <span><?= e($state[1]) ?></span>
  <?php if (Auth::can('settings.site')): ?>
  <form method="post" action="<?= e(admin_url('sections')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="section" value="<?= e($section) ?>">
    <input type="hidden" name="on" value="<?= $on ? '0' : '1' ?>">
    <button class="btn small<?= $on ? '' : ' primary' ?>"><?= $on ? 'Turn this page off' : 'Turn this page on' ?></button>
  </form>
  <?php endif; ?>
</div>
