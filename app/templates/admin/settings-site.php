<?php
use SPM\Core\Settings;
$v = static fn (string $k): string => e(Settings::get($k));
$chk = static fn (string $k): string => Settings::bool($k) ? ' checked' : '';
?>
<h1>Settings</h1>
<?= partial('partials/settings-tabs', ['tab' => $tab]) ?>
<form method="post" action="<?= e(admin_url('settings')) ?>" class="stack">
  <?= csrf_field() ?>
  <section class="panel">
    <h2>Site text</h2>
    <div class="grid2">
      <label>Site title <input name="site_title" value="<?= $v('site_title') ?>" required maxlength="120"></label>
      <label>Public address (for QR codes) <input name="site_url" value="<?= $v('site_url') ?>" maxlength="200" placeholder="https://example.org/"></label>
      <label>Ward name (default program heading) <input name="ward_name" value="<?= $v('ward_name') ?>" required maxlength="120"></label>
      <label>Church name line <input name="church_name" value="<?= $v('church_name') ?>" required maxlength="160"></label>
      <label>Meeting time line <input name="meeting_time" value="<?= $v('meeting_time') ?>" maxlength="160"></label>
      <label>Meetinghouse address <input name="address" value="<?= $v('address') ?>" maxlength="200"></label>
      <label class="full">Map link (optional; built from the address when empty) <input name="map_url" value="<?= $v('map_url') ?>" maxlength="500" placeholder="https://www.google.com/maps/…"></label>
    </div>
    <p class="muted small">The footer always shows: “<?= e(Settings::disclaimer()) ?>”</p>
  </section>
  <section class="panel">
    <h2>Programs</h2>
    <div class="grid2">
      <label>Recitation after the sacrament (this year) <input name="recitation_title" value="<?= $v('recitation_title') ?>" required maxlength="160"></label>
      <label>Fast Sunday testimony line <input name="testimony_line" value="<?= $v('testimony_line') ?>" maxlength="255"></label>
      <label>Seconds before the current program opens <input type="number" name="countdown_seconds" value="<?= $v('countdown_seconds') ?>" min="3" max="30"></label>
      <label>Time zone <select name="timezone"><?php foreach (\DateTimeZone::listIdentifiers(\DateTimeZone::AMERICA | \DateTimeZone::PACIFIC) as $tz): ?><option<?= Settings::get('timezone') === $tz ? ' selected' : '' ?>><?= e($tz) ?></option><?php endforeach; ?></select></label>
    </div>
    <p class="muted small">Changing the recitation only affects new programs; existing programs keep their title.</p>
    <label class="check"><input type="checkbox" name="show_past_programs" value="1"<?= $chk('show_past_programs') ?>> Show past programs to the public (they are always hidden from search engines)</label>
  </section>
  <section class="panel">
    <h2>Sections</h2>
    <label class="check"><input type="checkbox" name="show_missionaries" value="1"<?= $chk('show_missionaries') ?>> Show the Missionaries page</label>
    <label class="check"><input type="checkbox" name="show_leadership" value="1"<?= $chk('show_leadership') ?>> Show the Leadership page</label>
    <p class="muted small">Turning a page off keeps its information; visitors to its address are sent to the home page. A page that is on but has no names to show stays hidden until something is added.</p>
    <div class="grid2" data-unit-pair>
      <label>Our unit is a <select name="unit_type">
        <option value="ward"<?= Settings::get('unit_type') !== 'branch' ? ' selected' : '' ?>>Ward</option>
        <option value="branch"<?= Settings::get('unit_type') === 'branch' ? ' selected' : '' ?>>Branch</option>
      </select></label>
      <label>It belongs to a <select name="parent_type">
        <option value="stake"<?= Settings::get('parent_type') !== 'district' ? ' selected' : '' ?>>Stake</option>
        <option value="district"<?= Settings::get('parent_type') === 'district' ? ' selected' : '' ?>>District (branches only)</option>
      </select></label>
    </div>
    <p class="muted small">A stake can have wards and branches; a district has only branches. This changes the page and calling names (for example Bishop → Branch President, Stake President → District President).</p>
  </section>
  <div class="save-bar"><button class="btn primary">Save settings</button></div>
</form>
