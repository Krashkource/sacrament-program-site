<?php /* Installer step: site details. */
$s = $S['site'] ?? []; $v = static fn (string $k, string $d = ''): string => e((string) ($s[$k] ?? $d)); ?>
<h1>Your ward</h1>
<?php if (!empty($S['db_message'])): ?><div class="flash ok">Database connected. <?= e($S['db_message']) ?></div><?php endif; ?>
<form method="post" class="stack">
  <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
  <div class="grid2">
    <label>Ward or branch name <input name="ward_name" value="<?= $v('ward_name') ?>" required maxlength="120" placeholder="e.g. Riverside 3rd Ward"></label>
    <label>Site title <input name="site_title" value="<?= $v('site_title', 'Sacrament Meeting Programs') ?>" required maxlength="120"></label>
    <label>Meeting time line <input name="meeting_time" value="<?= $v('meeting_time', 'Sacrament Begins Sundays at 12:00 PM') ?>" maxlength="160"></label>
    <label>Meetinghouse address <input name="address" value="<?= $v('address') ?>" maxlength="200"></label>
    <label>Public address of this site <input name="site_url" value="<?= $v('site_url', $suggestUrl) ?>" maxlength="200"></label>
    <label>Time zone <select name="timezone"><?php foreach (DateTimeZone::listIdentifiers(DateTimeZone::AMERICA | DateTimeZone::PACIFIC) as $tz): ?><option<?= ($s['timezone'] ?? 'America/Denver') === $tz ? ' selected' : '' ?>><?= e($tz) ?></option><?php endforeach; ?></select></label>
    <label>Our unit is a <select name="unit_type"><option value="ward">Ward</option><option value="branch"<?= ($s['unit_type'] ?? '') === 'branch' ? ' selected' : '' ?>>Branch</option></select></label>
    <label>It belongs to a <select name="parent_type"><option value="stake">Stake</option><option value="district"<?= ($s['parent_type'] ?? '') === 'district' ? ' selected' : '' ?>>District (branches only)</option></select></label>
  </div>
  <h2>Admin address</h2>
  <p>The admin area lives at a hidden address that is never linked from the site. Keep the suggested one or choose your own (12+ characters, with a number). <strong>Write it down</strong> — it is not shown anywhere else.</p>
  <label>Admin address <span class="row"><span class="muted"><?= e(rtrim($s['site_url'] ?? $suggestUrl, '/')) ?>/</span><input name="admin_path" value="<?= e($S['admin_path'] ?? '') ?>" required maxlength="64" style="max-width:20rem" autocomplete="off"></span></label>
  <button class="btn primary">Continue</button>
</form>
