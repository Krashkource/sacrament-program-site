<?php /** @var list<array> $rows */ ?>
<h1>Missionaries</h1>
<?= partial('partials/section-switch', ['section' => 'missionaries', 'hasEntries' => \SPM\Domain\Missionaries::serving() !== []]) ?>
<form method="post" action="<?= e(admin_url('missionaries')) ?>" class="panel" data-rows-form>
  <?= csrf_field() ?>
  <p class="muted small">Missionaries are hidden from the public page automatically on their return date. Emails are shown to visitors only after a click, so simple scrapers can't collect them.</p>
  <div class="table-scroll">
  <table class="tbl rows-table">
    <thead><tr><th></th><th>Name</th><th>Mission</th><th>Departure</th><th>Return</th><th>Email</th><th></th></tr></thead>
    <tbody data-rows>
    <?php foreach (array_merge($rows, [null]) as $i => $m): ?>
      <tr data-row<?= $m === null ? ' data-template hidden' : '' ?>>
        <td class="handle" aria-hidden="true">⋮⋮</td>
        <td><input name="rows[<?= $i ?>][name]" value="<?= e($m['name'] ?? '') ?>" maxlength="160" aria-label="Name" placeholder="Elder / Sister …"></td>
        <td><input name="rows[<?= $i ?>][mission]" value="<?= e($m['mission'] ?? '') ?>" maxlength="200" aria-label="Mission"></td>
        <td><input type="date" name="rows[<?= $i ?>][departure_date]" value="<?= e($m['departure_date'] ?? '') ?>" aria-label="Departure"></td>
        <td><input type="date" name="rows[<?= $i ?>][return_date]" value="<?= e($m['return_date'] ?? '') ?>" aria-label="Return"></td>
        <td><input type="email" name="rows[<?= $i ?>][email]" value="<?= e($m['email'] ?? '') ?>" maxlength="190" aria-label="Email"></td>
        <td class="nowrap"><button type="button" class="btn small" data-up aria-label="Move up">▲</button><button type="button" class="btn small" data-down aria-label="Move down">▼</button><button type="button" class="btn small danger" data-remove aria-label="Remove">✕</button></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <div class="row"><button type="button" class="btn" data-add-row>Add missionary</button><button class="btn primary">Save</button></div>
</form>
<section class="panel">
  <h2>Import a CSV file</h2>
  <form method="post" action="<?= e(admin_url('missionaries/import')) ?>" enctype="multipart/form-data" class="row">
    <?= csrf_field() ?>
    <input type="file" name="csv" accept=".csv,text/csv" required>
    <button class="btn">Import</button>
  </form>
  <p class="muted small">Columns with headings like Name, Mission, Departure, Return and Email, in any order. Names already in the list are updated.</p>
</section>
