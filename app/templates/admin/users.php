<?php
/** @var list<array> $users @var array<int,string> $assignable @var array $user */
use SPM\Auth\Roles;
?>
<h1>Accounts</h1>
<div class="panel">
<table class="tbl">
  <thead><tr><th>Name</th><th>Email</th><th>Level</th><th>Two-step</th><th>Last sign-in</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($users as $u): ?>
    <tr class="<?= (int) $u['active'] ? '' : 'inactive' ?>">
      <td><?= e($u['name']) ?><?= (int) $u['active'] ? '' : ' <span class="badge">Inactive</span>' ?></td>
      <td><?= e($u['email']) ?></td><td><?= e(Roles::name((int) $u['level'])) ?></td>
      <td><?= $u['mfa_confirmed_at'] ? ($u['mfa_method'] === 'totp' ? 'App' : 'Email') : '<span class="muted">Not set up</span>' ?></td>
      <td><?= $u['last_login_at'] ? e(\SPM\Core\Clock::display($u['last_login_at'])) : '—' ?></td>
      <td><?php if (Roles::canManage((int) $user['level'], (int) $u['level']) || ((int) $user['level'] === Roles::OWNER && (int) $u['id'] !== (int) $user['id'])): ?><a href="<?= e(admin_url('users/' . $u['id'])) ?>">Manage</a><?php endif; ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<section class="panel" id="new">
  <h2>Add an account</h2>
  <form method="post" action="<?= e(admin_url('users/new')) ?>" class="grid3">
    <?= csrf_field() ?>
    <label>Name <input name="name" required maxlength="120"></label>
    <label>Email <input type="email" name="email" required maxlength="190"></label>
    <label>Level <select name="level"><?php foreach ($assignable as $lvl => $name): ?><option value="<?= $lvl ?>"<?= $lvl === Roles::HELPER ? ' selected' : '' ?>><?= e($name) ?></option><?php endforeach; ?></select></label>
    <div class="full"><button class="btn primary">Create account</button>
      <span class="muted small">They get a temporary password and set up two-step sign-in when they first sign in.</span></div>
  </form>
  <details class="perm-table"><summary>What each level can do</summary><?= partial('partials/permissions', []) ?></details>
</section>
