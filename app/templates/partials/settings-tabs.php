<?php /* Tabs shown on every Settings page. */
use SPM\Auth\Auth; ?>
<nav class="tabs" aria-label="Settings">
  <a href="<?= e(admin_url('settings')) ?>"<?= $tab === 'site' ? ' aria-current="page"' : '' ?>>Site</a>
  <?php if (Auth::can('email.manage')): ?><a href="<?= e(admin_url('settings/email')) ?>"<?= $tab === 'email' ? ' aria-current="page"' : '' ?>>Email</a><?php endif; ?>
  <?php if (Auth::can('backgrounds.manage')): ?><a href="<?= e(admin_url('settings/backgrounds')) ?>"<?= $tab === 'backgrounds' ? ' aria-current="page"' : '' ?>>Backgrounds</a><?php endif; ?>
  <?php if (Auth::can('settings.technical')): ?><a href="<?= e(admin_url('settings/advanced')) ?>"<?= $tab === 'advanced' ? ' aria-current="page"' : '' ?>>Advanced</a><?php endif; ?>
</nav>
