<?php
/** @var list<array> $upcoming @var list<array> $past @var ?array $taken @var string $suggestDate @var ?array $latest @var ?array $current */
use SPM\Domain\Programs;
$row = static function (array $p) use ($current): string {
    $live = $current && $current['id'] === $p['id'];
    return '<tr><td><a href="' . e(admin_url('programs/' . $p['id'])) . '">' . e(long_date($p['meeting_date'])) . '</a>'
        . ($live ? ' <span class="badge live">On the site now</span>' : '') . '</td><td>' . e(Programs::TYPES[$p['type']]) . '</td>'
        . '<td><span class="badge ' . e($p['status']) . '">' . e(Programs::STATUSES[$p['status']]) . '</span></td>'
        . '<td class="r"><a href="' . e(admin_url('programs/' . $p['id'] . '/preview')) . '">Preview</a></td></tr>';
};
?>
<h1>Programs</h1>
<?php if ($taken): ?>
  <div class="flash error" role="alert">A program for <?= e(long_date($taken['meeting_date'])) ?> already exists (<?= e(Programs::STATUSES[$taken['status']]) ?>).
    <a href="<?= e(admin_url('programs/' . $taken['id'])) ?>">Open that program</a></div>
<?php endif; ?>
<section class="panel" id="new">
  <h2>New program</h2>
  <form method="post" action="<?= e(admin_url('programs/new')) ?>" class="grid3" data-new-program>
    <?= csrf_field() ?>
    <label>Meeting date <input type="date" name="meeting_date" value="<?= e($suggestDate) ?>" required data-date-check data-check-url="<?= e(admin_url('programs/check-date')) ?>" data-auto-type></label>
    <label>Meeting type
      <select name="type" data-type-select>
        <?php foreach (Programs::TYPES as $k => $v): ?><option value="<?= e($k) ?>"<?= ($k === 'fast') === Programs::isFirstSunday($suggestDate) ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
      </select></label>
    <label>Start from
      <select name="start" data-start>
        <option value="standard">The standard layout</option>
        <?php if ($latest): ?><option value="copy" selected>A copy of <?= e(long_date($latest['meeting_date'])) ?></option><?php endif; ?>
      </select></label>
    <?php if ($latest): ?><input type="hidden" name="copy_from" value="<?= (int) $latest['id'] ?>"><?php endif; ?>
    <p class="full date-msg" data-date-msg aria-live="polite"></p>
    <div class="full"><button class="btn primary" data-create>Create program</button></div>
  </form>
</section>
<section class="panel">
  <h2>Upcoming</h2>
  <?php if ($upcoming): ?>
  <table class="tbl"><thead><tr><th>Date</th><th>Type</th><th>Status</th><th></th></tr></thead><tbody><?php foreach ($upcoming as $p) { echo $row($p); } ?></tbody></table>
  <?php else: ?><p class="muted">None yet.</p><?php endif; ?>
</section>
<section class="panel">
  <h2>Past</h2>
  <?php if ($past): ?>
  <table class="tbl"><thead><tr><th>Date</th><th>Type</th><th>Status</th><th></th></tr></thead><tbody><?php foreach ($past as $p) { echo $row($p); } ?></tbody></table>
  <?php else: ?><p class="muted">None yet.</p><?php endif; ?>
</section>
