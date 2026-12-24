<?php
/**
 * The program editor.
 * @var array $program @var list<array> $items @var list<array> $announcements @var array $hymns
 * @var list<array> $backgrounds @var ?array $previous @var bool $canEdit @var bool $canPublish @var bool $canDelete @var bool $isPublic
 */
use SPM\Core\Settings;
use SPM\Domain\Hymns;
use SPM\Domain\Programs;
$pid = (int) $program['id'];
$dis = $canEdit ? '' : ' disabled';
?>
<p><a href="<?= e(admin_url('programs')) ?>">&larr; Programs</a></p>
<div class="editor-head">
  <h1><?= e(long_date($program['meeting_date'])) ?></h1>
  <span class="badge <?= e($program['status']) ?>"><?= e(Programs::STATUSES[$program['status']]) ?></span>
  <?php if ($isPublic): ?><span class="badge live">On the public site</span><?php endif; ?>
</div>
<?php if (!$canEdit): ?><div class="flash info">This program is published. Only the bishopric (or higher) can change it.</div><?php endif; ?>

<div class="editor">
<form method="post" action="<?= e(admin_url('programs/' . $pid)) ?>" id="program-form" class="panel" data-program-form>
  <?= csrf_field() ?>
  <input type="hidden" name="items_json" id="items_json">
  <input type="hidden" name="after" value="">
  <h2>Heading</h2>
  <div class="grid2">
    <label>Meeting date <input type="date" name="meeting_date" value="<?= e($program['meeting_date']) ?>" required data-date-check data-check-url="<?= e(admin_url('programs/check-date')) ?>" data-except="<?= $pid ?>"<?= $dis ?>></label>
    <label>Meeting type <select name="type" data-type-select<?= $dis ?>>
      <?php foreach (Programs::TYPES as $k => $v): ?><option value="<?= e($k) ?>"<?= $program['type'] === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
    </select></label>
    <p class="full date-msg" data-date-msg aria-live="polite"></p>
    <label>Ward line <input name="heading_ward" value="<?= e($program['heading_ward'] ?? '') ?>" placeholder="<?= e(Settings::get('ward_name')) ?>" maxlength="160"<?= $dis ?>></label>
    <label>Church line <input name="heading_church" value="<?= e($program['heading_church'] ?? '') ?>" placeholder="<?= e(Settings::get('church_name')) ?>" maxlength="160"<?= $dis ?>></label>
    <label>Presiding <input name="presiding" value="<?= e($program['presiding'] ?? '') ?>" maxlength="160" placeholder="e.g. Bishop Jones"<?= $dis ?>></label>
    <label>Conducting <input name="conducting" value="<?= e($program['conducting'] ?? '') ?>" maxlength="160" placeholder="e.g. Brother Lee"<?= $dis ?>></label>
  </div>
  <p class="muted small">Leave the ward and Church lines empty to use the site defaults. For a fast Sunday, “Fast and Testimony Meeting” is printed under the date.</p>

  <h2>Program</h2>
  <p class="muted small">Drag rows (or use ▲ ▼) to change the order. Empty rows are left off the printed program.</p>
  <ol class="items" id="items" data-editable="<?= $canEdit ? '1' : '0' ?>"></ol>
  <?php if ($canEdit): ?>
  <div class="add-items" role="group" aria-label="Add a row">
    <span class="muted small">Add:</span>
    <button type="button" class="btn small" data-add="hymn">Hymn</button>
    <button type="button" class="btn small" data-add="speaker">Speaker</button>
    <button type="button" class="btn small" data-add="music">Musical number</button>
    <button type="button" class="btn small" data-add="prayer">Prayer</button>
    <button type="button" class="btn small" data-add="custom">Custom row</button>
    <button type="button" class="btn small" data-add="center">Centered line</button>
    <button type="button" class="btn small" data-add="recitation">Recitation</button>
    <button type="button" class="btn small" data-add="testimonies">Testimonies</button>
    <button type="button" class="btn small" data-add="business">Ward business</button>
    <button type="button" class="btn small" data-add="sacrament">Sacrament</button>
  </div>
  <?php endif; ?>

  <h2>Page</h2>
  <div class="grid2">
    <label>Announcements go
      <select name="announce_placement"<?= $dis ?>>
        <option value="newpage"<?= $program['announce_placement'] !== 'bottom' ? ' selected' : '' ?>>On a new page after the program</option>
        <option value="bottom"<?= $program['announce_placement'] === 'bottom' ? ' selected' : '' ?>>At the bottom of the program page</option>
      </select></label>
    <label>Background
      <select name="background"<?= $dis ?>>
        <option value="">Automatic</option>
        <?php foreach ($backgrounds as $bg): ?><option value="<?= e($bg['name']) ?>"<?= $program['background'] === $bg['name'] ? ' selected' : '' ?>><?= e($bg['label']) ?></option><?php endforeach; ?>
      </select></label>
  </div>
  <?php if ($canEdit): ?>
  <div class="save-bar">
    <button class="btn primary" type="submit">Save</button>
    <button class="btn" type="submit" data-after="preview">Save and preview</button>
    <span class="dirty-note" data-dirty-note hidden>Unsaved changes</span>
  </div>
  <?php endif; ?>
</form>

<aside class="side">
  <section class="panel">
    <h2>Publishing</h2>
    <p class="small">A published program appears on the public site at 12:00 a.m. on the Monday of its week (<?= e(short_date(Programs::weekStart($program['meeting_date']))) ?>).</p>
    <?php
    $statusBtn = static function (string $to, string $label, string $cls = 'btn') use ($pid): string {
        return '<form method="post" action="' . e(admin_url('programs/' . $pid . '/status')) . '">' . csrf_field()
            . '<input type="hidden" name="to" value="' . e($to) . '"><button class="' . $cls . '" data-unsaved-check>' . e($label) . '</button></form>';
    };
    if ($canPublish) {
        if ($program['status'] !== 'published') { echo $statusBtn('published', 'Publish', 'btn primary'); }
        if ($program['status'] !== 'draft') { echo $statusBtn('draft', $program['status'] === 'published' ? 'Unpublish (back to draft)' : 'Back to draft'); }
    } else {
        if ($program['status'] === 'draft') { echo $statusBtn('review', 'Ready for review', 'btn primary'); }
        if ($program['status'] === 'review') { echo $statusBtn('draft', 'Back to draft'); }
    }
    ?>
    <div class="row">
      <a class="btn" href="<?= e(admin_url('programs/' . $pid . '/preview')) ?>" data-unsaved-check>Preview</a>
      <a class="btn" href="<?= e(admin_url('programs/' . $pid . '/pdf')) ?>" data-unsaved-check>Download PDF</a>
    </div>
    <p class="muted small">The PDF is made fresh from the saved program each time it is downloaded.</p>
  </section>
  <?php if ($canDelete): ?>
  <section class="panel danger-zone">
    <h2>Delete</h2>
    <form method="post" action="<?= e(admin_url('programs/' . $pid . '/delete')) ?>" class="stack">
      <?= csrf_field() ?>
      <label class="confirm-label"><span>Type <code><?= e($program['meeting_date']) ?></code> to confirm</span> <input name="confirm" autocomplete="off" required></label>
      <button class="btn danger">Delete this program</button>
    </form>
  </section>
  <?php endif; ?>
</aside>
</div>

<section class="panel" id="announcements">
  <h2>Announcements</h2>
  <p class="muted small">Each announcement has a title, formatted text and up to one photo (shown below the text).</p>
  <?php foreach ($announcements as $i => $a): ?>
  <form method="post" enctype="multipart/form-data" action="<?= e(admin_url('announcements/' . $a['id'])) ?>" class="ann-edit" id="ann-<?= (int) $a['id'] ?>" data-ann-form>
    <?= csrf_field() ?>
    <div class="ann-top">
      <label class="grow">Title <input name="title" value="<?= e($a['title']) ?>" maxlength="200" required<?= $dis ?>></label>
      <?php if ($canEdit): ?>
      <div class="row tight">
        <button class="btn small" formaction="<?= e(admin_url('announcements/' . $a['id'] . '/move')) ?>" name="dir" value="up" formnovalidate<?= $i === 0 ? ' disabled' : '' ?> aria-label="Move up">▲</button>
        <button class="btn small" formaction="<?= e(admin_url('announcements/' . $a['id'] . '/move')) ?>" name="dir" value="down" formnovalidate<?= $i === count($announcements) - 1 ? ' disabled' : '' ?> aria-label="Move down">▼</button>
        <button class="btn small danger" formaction="<?= e(admin_url('announcements/' . $a['id'] . '/delete')) ?>" formnovalidate data-confirm="Delete the announcement “<?= e($a['title']) ?>”?">Delete</button>
      </div>
      <?php endif; ?>
    </div>
    <div class="quill-wrap"><div class="quill" data-quill<?= $canEdit ? '' : ' data-readonly' ?>><?= $a['body_html'] ?></div></div>
    <input type="hidden" name="body_html" value="<?= e($a['body_html']) ?>">
    <?php if ($canEdit): ?><p class="muted small">Please do not paste hymn or song lyrics, or other people's writing, unless you have permission. Hymn titles and numbers are fine.</p><?php endif; ?>
    <div class="grid2">
      <label>Also show on later programs until (optional)
        <input type="date" name="show_until" value="<?= e($a['show_until'] ?? '') ?>"<?= $dis ?>></label>
      <div class="photo-box">
        <?php if ($a['photo']): ?>
          <img src="<?= e(url('/photo/' . $a['photo'])) ?>" alt="<?= e($a['photo_alt'] ?? '') ?>" class="thumb">
          <?php if ($canEdit): ?><button class="btn small" formaction="<?= e(admin_url('announcements/' . $a['id'] . '/photo-remove')) ?>" formnovalidate>Remove photo</button><?php endif; ?>
          <label>Photo description (for screen readers) <input name="photo_alt" value="<?= e($a['photo_alt'] ?? '') ?>" maxlength="255"<?= $dis ?>></label>
        <?php endif; ?>
        <?php if ($canEdit): ?>
        <label><?= $a['photo'] ? 'Replace photo' : 'Photo (optional)' ?> <input type="file" name="photo" accept="image/jpeg,image/png" data-photo data-max="<?= \SPM\Domain\Images::maxUploadBytes() ?>"></label>
        <p class="consent small" data-consent hidden>
          <label class="check"><input type="checkbox" name="consent" value="1"> Only upload photos of people who have given their direct consent. For children, get a parent's or guardian's consent.</label>
        </p>
        <p class="muted small">JPEG or PNG, up to <?= e(\SPM\Domain\Images::maxUploadLabel()) ?>. Photos are resized and all hidden information (such as location) is removed.</p>
        <?php endif; ?>
      </div>
    </div>
    <?php if ($canEdit): ?><button class="btn primary" type="submit">Save announcement</button><?php endif; ?>
  </form>
  <?php endforeach; ?>
  <?php if (!$announcements): ?><p class="muted">No announcements yet.</p><?php endif; ?>
  <?php if ($canEdit): ?>
  <div class="row">
    <form method="post" action="<?= e(admin_url('programs/' . $pid . '/announcements')) ?>" class="row add-ann">
      <?= csrf_field() ?>
      <input name="title" placeholder="New announcement title" maxlength="200" aria-label="New announcement title">
      <button class="btn" data-unsaved-check>Add announcement</button>
    </form>
    <?php if ($previous): ?>
    <form method="post" action="<?= e(admin_url('programs/' . $pid . '/announcements/copy')) ?>">
      <?= csrf_field() ?><input type="hidden" name="from" value="<?= (int) $previous['id'] ?>">
      <button class="btn" data-unsaved-check data-confirm="Copy all announcements from <?= e(long_date($previous['meeting_date'])) ?>?">Copy from <?= e(short_date($previous['meeting_date'])) ?></button>
    </form>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</section>

<script type="application/json" id="editor-data"><?= json_encode([
    'items' => array_map(static fn ($it) => [
        'type' => $it['type'], 'label' => $it['label'], 'value' => $it['value'], 'book' => $it['book'],
        'number' => $it['number'] !== null ? (int) $it['number'] : null, 'extra' => $it['extra'],
    ], $items),
    'hymns' => $hymns,
    'books' => Hymns::BOOKS,
    'types' => Programs::ITEM_TYPES,
    'recitation' => Settings::get('recitation_title'),
    'testimonyLine' => Settings::get('testimony_line'),
    'checkUrl' => admin_url('programs/check-date'),
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
