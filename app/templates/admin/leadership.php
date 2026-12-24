<?php
/** @var array $tree @var array<int, list<string>> $byCalling @var list<array> $custom */
use SPM\Domain\Leadership;
$n = 0;
?>
<h1><?= e(Leadership::title()) ?></h1>
<?= partial('partials/section-switch', ['section' => 'leadership', 'hasEntries' => Leadership::hasEntries()]) ?>
<form method="post" action="<?= e(admin_url('leadership')) ?>" data-leader-form>
  <?= csrf_field() ?>
  <p class="muted small">Only names and callings are shown publicly. Leave a calling empty to hide it; a group with no names is hidden too. Clerk and high council callings can have more than one person: use “+” to add another.</p>
  <?php foreach ($tree as $unit => $groups): ?>
  <section class="panel">
    <h2><?= e(Leadership::unitLabel($unit)) ?></h2>
    <div class="leader-groups">
    <?php foreach ($groups as $group => $callings): ?>
      <fieldset class="leader-group">
        <legend><?= e(Leadership::groupName($group, $unit)) ?></legend>
        <?php foreach ($callings as $c): $names = $byCalling[(int) $c['id']] ?? ['']; foreach ($names as $k => $name): ?>
          <div class="leader-row" data-calling="<?= (int) $c['id'] ?>">
            <input type="hidden" name="rows[<?= $n ?>][calling_id]" value="<?= (int) $c['id'] ?>">
            <label><?= e(Leadership::callingName($c)) ?> <input name="rows[<?= $n++ ?>][name]" value="<?= e($name) ?>" maxlength="160"></label>
            <?php if ($k === 0 && Leadership::allowsMultiple($c)): ?><button type="button" class="btn small" data-add-same aria-label="Add another <?= e(Leadership::callingName($c)) ?>">+</button><?php endif; ?>
          </div>
        <?php endforeach; endforeach; ?>
      </fieldset>
    <?php endforeach; ?>
    </div>
  </section>
  <?php endforeach; ?>
  <section class="panel">
    <h2>Other callings</h2>
    <p class="muted small">For a calling that isn't in the list above.</p>
    <div data-custom-rows>
      <?php foreach (array_merge($custom, [null]) as $l): ?>
      <div class="grid4 custom-row"<?= $l === null ? ' data-template hidden' : '' ?>>
        <label>Unit <select name="rows[<?= $n ?>][custom_unit]"><option value="ward"<?= ($l['custom_unit'] ?? '') !== 'stake' ? ' selected' : '' ?>><?= e(Leadership::unitLabel('ward')) ?></option><option value="stake"<?= ($l['custom_unit'] ?? '') === 'stake' ? ' selected' : '' ?>><?= e(Leadership::unitLabel('stake')) ?></option></select></label>
        <label>Group <input name="rows[<?= $n ?>][custom_group]" value="<?= e($l['custom_group'] ?? '') ?>" maxlength="80" placeholder="e.g. Ward Council"></label>
        <label>Calling <input name="rows[<?= $n ?>][custom_title]" value="<?= e($l['custom_title'] ?? '') ?>" maxlength="120"></label>
        <label>Name <input name="rows[<?= $n++ ?>][name]" value="<?= e($l['name'] ?? '') ?>" maxlength="160"></label>
      </div>
      <?php endforeach; ?>
    </div>
    <button type="button" class="btn" data-add-custom>Add another calling</button>
  </section>
  <div class="save-bar"><button class="btn primary">Save</button></div>
</form>
