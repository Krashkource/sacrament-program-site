<?php /* Table of what each account level may do. */
use SPM\Auth\Roles;
$rows = [
    'Create and edit draft programs and announcements' => Roles::HELPER,
    'Publish, unpublish, delete programs; edit published ones' => Roles::BISHOPRIC,
    'Edit missionaries and leadership' => Roles::BISHOPRIC,
    'Export QR codes; see the activity log' => Roles::BISHOPRIC,
    'Site settings, email, backgrounds, section switches' => Roles::ADMIN,
    'Manage accounts below their own level' => Roles::ADMIN,
    'Manage Administrators; advanced settings; transfer ownership' => Roles::OWNER,
];
?>
<table class="tbl perm">
  <thead><tr><th></th><?php foreach ([Roles::OWNER, Roles::ADMIN, Roles::BISHOPRIC, Roles::HELPER] as $l): ?><th><?= e(Roles::name($l)) ?></th><?php endforeach; ?></tr></thead>
  <tbody><?php foreach ($rows as $label => $min): ?><tr><td><?= e($label) ?></td>
    <?php foreach ([Roles::OWNER, Roles::ADMIN, Roles::BISHOPRIC, Roles::HELPER] as $l): ?><td class="c"><?= $l >= $min ? '✓' : '' ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody>
</table>
