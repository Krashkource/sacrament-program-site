<?php
/** @var ?array $current @var list<array> $programs @var list<array> $archive @var bool $countdown */
use SPM\Core\Clock;
use SPM\Core\Settings;
?>
<section class="panel">
  <h2 class="panel-title">Sacrament Meeting Programs</h2>
  <?php if ($countdown && $current): ?>
  <div class="countdown" id="countdown" data-href="<?= e(url('/program/' . $current['meeting_date'])) ?>" data-seconds="<?= (int) Settings::get('countdown_seconds') ?>" hidden>
    <p>Opening the program for <strong><?= e(long_date($current['meeting_date'])) ?></strong> in <span class="count" aria-live="polite"><?= (int) Settings::get('countdown_seconds') ?></span> seconds&hellip;</p>
    <div class="row"><a class="btn primary" href="<?= e(url('/program/' . $current['meeting_date'])) ?>">Open now</a><button type="button" class="btn" id="stay">Stay on this page</button></div>
  </div>
  <?php endif; ?>
  <?php if (!$programs && !$archive): ?>
    <p class="empty">No programs available yet. Please check back later.</p>
  <?php else: ?>
  <ul class="program-list">
    <?php foreach ($programs as $p): $isCurrent = $current && $p['id'] === $current['id']; ?>
    <li<?= $isCurrent ? ' class="current"' : '' ?>>
      <a href="<?= e(url('/program/' . $p['meeting_date'])) ?>"><span class="d"><?= e(long_date($p['meeting_date'])) ?></span>
        <?php if ($p['type'] === 'fast'): ?><span class="tag">Fast and Testimony</span><?php endif; ?>
        <?php if ($isCurrent): ?><span class="tag now"><?= $p['meeting_date'] >= Clock::today() ? 'This week' : 'Latest' ?></span><?php endif; ?></a>
    </li>
    <?php endforeach; ?>
  </ul>
  <?php if ($archive): ?>
  <details class="archive">
    <summary>Older programs (PDF)</summary>
    <ul class="program-list">
      <?php foreach ($archive as $a): ?>
      <li><a href="<?= e(url('/archive/' . $a['file'])) ?>"><span class="d"><?= e($a['meeting_date'] ? long_date($a['meeting_date']) : $a['original_name']) ?></span><span class="tag">PDF</span></a></li>
      <?php endforeach; ?>
    </ul>
  </details>
  <?php endif; ?>
  <?php endif; ?>
</section>
