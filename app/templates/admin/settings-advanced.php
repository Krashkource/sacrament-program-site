<?php
/** @var array $counts @var int $callingCount @var list<array> $archive */
use SPM\Auth\Roles;
use SPM\Core\Settings;
use SPM\Domain\Hymns;
?>
<h1>Settings</h1>
<?= partial('partials/settings-tabs', ['tab' => $tab]) ?>
<form method="post" action="<?= e(admin_url('settings/advanced')) ?>" class="panel stack">
  <?= csrf_field() ?><input type="hidden" name="action" value="levels">
  <h2>Level names</h2>
  <div class="grid4">
    <?php foreach ([4, 3, 2, 1] as $l): ?><label>Level <?= $l ?> <input name="level_name_<?= $l ?>" value="<?= e(Settings::get('level_name_' . $l)) ?>" maxlength="40"></label><?php endforeach; ?>
  </div>
  <p class="muted small">Renaming changes only the labels; what each level can do stays the same.</p>
  <div><button class="btn">Save names</button></div>
</form>
<section class="panel">
  <h2>Hymn lists</h2>
  <p class="muted small">One hymn per line as <code>number | title</code>. Lines starting with # are ignored. Saving replaces the whole list for that book.</p>
  <div class="grid2">
  <?php foreach (Hymns::BOOKS as $book => $name): $book = (string) $book; ?>
    <form method="post" action="<?= e(admin_url('settings/advanced')) ?>" class="stack">
      <?= csrf_field() ?><input type="hidden" name="action" value="hymns"><input type="hidden" name="book" value="<?= e($book) ?>">
      <label><?= e($name) ?> (<?= (int) $counts[$book] ?> titles) <textarea name="list" rows="8"><?= e(Hymns::export($book)) ?></textarea></label>
      <div class="row"><button class="btn">Save list</button><a class="btn" href="<?= e(admin_url('settings/export/hymns-' . $book)) ?>">Download</a></div>
    </form>
  <?php endforeach; ?>
  </div>
</section>
<form method="post" action="<?= e(admin_url('settings/advanced')) ?>" class="panel stack">
  <?= csrf_field() ?><input type="hidden" name="action" value="callings">
  <h2>Callings list (<?= (int) $callingCount ?>)</h2>
  <p class="muted small">One per line: <code>ward|stake | Group | Calling | Branch/district wording (optional)</code>. Names already entered stay with their calling.</p>
  <textarea name="list" rows="10"><?= e(\SPM\Domain\Leadership::exportCallings()) ?></textarea>
  <div class="row"><button class="btn">Save callings</button><a class="btn" href="<?= e(admin_url('settings/export/callings')) ?>">Download</a></div>
</form>
<section class="panel">
  <h2>Archive of old PDF programs</h2>
  <form method="post" action="<?= e(admin_url('settings/advanced')) ?>" enctype="multipart/form-data" class="row">
    <?= csrf_field() ?><input type="hidden" name="action" value="archive">
    <input type="file" name="pdfs[]" accept="application/pdf" multiple required>
    <button class="btn">Add PDFs</button>
  </form>
  <p class="muted small">Name files like <code>2026.12.06-Program.pdf</code> so the date is read from the name. Archived PDFs are read-only and follow the “show past programs” setting.</p>
  <?php if ($archive): ?>
  <table class="tbl"><tbody>
  <?php foreach ($archive as $a): ?>
    <tr><td><?= e($a['meeting_date'] ? long_date($a['meeting_date']) : 'No date') ?></td><td><?= e($a['original_name']) ?></td>
      <td class="r"><form method="post" action="<?= e(admin_url('settings/advanced')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="archive-delete"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><button class="btn small danger" data-confirm="Remove this PDF from the archive?">Remove</button></form></td></tr>
  <?php endforeach; ?>
  </tbody></table>
  <?php endif; ?>
</section>
