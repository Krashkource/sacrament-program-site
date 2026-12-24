<?php /** @var list<array> $backgrounds */ use SPM\Domain\Backgrounds; ?>
<h1>Settings</h1>
<?= partial('partials/settings-tabs', ['tab' => $tab]) ?>
<form method="post" action="<?= e(admin_url('settings/backgrounds')) ?>" class="panel">
  <?= csrf_field() ?>
  <p class="muted small">Turned-on backgrounds are used at random on the site and, faded, behind printed programs (unless a program picks one).</p>
  <div class="bg-grid">
    <?php foreach ($backgrounds as $bg): $exists = is_file(Backgrounds::path($bg)); ?>
    <div class="bg-card">
      <?php if ($exists): ?><img src="<?= e(Backgrounds::url($bg)) ?>" alt="" loading="lazy"><?php else: ?><div class="missing">File missing</div><?php endif; ?>
      <label class="check"><input type="checkbox" name="enabled[]" value="<?= (int) $bg['id'] ?>"<?= (int) $bg['enabled'] ? ' checked' : '' ?><?= $exists ? '' : ' disabled' ?>> <?= e($bg['label']) ?></label>
      <span class="muted small"><?= $bg['source'] === 'builtin' ? 'Built-in' : 'Uploaded' ?></span>
      <?php if ($bg['source'] === 'upload'): ?><button class="btn small danger" name="action" value="delete" formaction="<?= e(admin_url('settings/backgrounds?id=' . (int) $bg['id'])) ?>" formnovalidate data-confirm="Delete this background?">Delete</button><?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
  <div class="row"><button class="btn primary" name="action" value="save">Save</button><button class="btn" name="action" value="restore" formnovalidate>Restore built-in set</button></div>
</form>
<form method="post" action="<?= e(admin_url('settings/backgrounds')) ?>" enctype="multipart/form-data" class="panel stack">
  <?= csrf_field() ?><input type="hidden" name="action" value="upload">
  <h2>Add your own</h2>
  <div class="grid2">
    <label>Image (JPEG or PNG, landscape works best) <input type="file" name="image" accept="image/jpeg,image/png" required></label>
    <label>Name <input name="label" maxlength="120" placeholder="e.g. Our meetinghouse in spring"></label>
  </div>
  <label class="check"><input type="checkbox" name="rights" value="1" required> I took this photo or have permission to use it. (Don't upload images from Church websites; their use is restricted.)</label>
  <p class="muted small">The image is cropped to fit, and all hidden information (such as location) is removed.</p>
  <div><button class="btn">Upload</button></div>
</form>
