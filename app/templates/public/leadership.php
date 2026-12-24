<?php
/** @var array<string, array<string, list<array>>> $groups */
use SPM\Domain\Leadership;
?>
<section class="panel">
  <h2 class="panel-title"><?= e(Leadership::title()) ?></h2>
  <?php if (!$groups): ?>
    <p class="empty">No leaders are listed right now.</p>
  <?php endif; ?>
  <?php foreach ($groups as $unit => $byGroup): ?>
    <h3 class="unit"><?= e(Leadership::unitLabel($unit)) ?></h3>
    <div class="groups">
    <?php foreach ($byGroup as $group => $people): ?>
      <div class="group">
        <h4><?= e($group) ?></h4>
        <dl>
        <?php foreach ($people as $l): ?>
          <div><dt><?= e($l['calling']) ?></dt><dd><?= e($l['name']) ?></dd></div>
        <?php endforeach; ?>
        </dl>
      </div>
    <?php endforeach; ?>
    </div>
  <?php endforeach; ?>
</section>
