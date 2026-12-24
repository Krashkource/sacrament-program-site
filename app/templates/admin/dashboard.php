<?php
/** @var ?array $current @var list<array> $upcoming @var list<string> $warnings @var string $nextSunday */
use SPM\Auth\Auth;
use SPM\Domain\Programs;
?>
<h1>Dashboard</h1>
<?php foreach ($warnings as $w): ?><div class="flash warn"><?= e($w) ?></div><?php endforeach; ?>
<div class="grid2">
  <section class="panel">
    <h2>On the public site now</h2>
    <?php if ($current): ?>
      <p class="big"><?= e(long_date($current['meeting_date'])) ?></p>
      <div class="row"><a class="btn" href="<?= e(admin_url('programs/' . $current['id'])) ?>">Edit</a>
        <a class="btn" href="<?= e(url('/program/' . $current['meeting_date'])) ?>" target="_blank" rel="noopener">View</a></div>
    <?php else: ?>
      <p class="muted">No program is public yet. A published program appears at 12:00 a.m. on the Monday of its week.</p>
    <?php endif; ?>
  </section>
  <section class="panel">
    <h2>Coming up</h2>
    <?php if (!$upcoming): ?><p class="muted">No upcoming programs.</p><?php endif; ?>
    <ul class="plain">
      <?php foreach ($upcoming as $p): ?>
      <li><a href="<?= e(admin_url('programs/' . $p['id'])) ?>"><?= e(long_date($p['meeting_date'])) ?></a>
        <span class="badge <?= e($p['status']) ?>"><?= e(Programs::STATUSES[$p['status']]) ?></span></li>
      <?php endforeach; ?>
    </ul>
    <?php if (Auth::can('programs.edit')): ?><p><a class="btn primary" href="<?= e(admin_url('programs')) ?>#new">New program</a></p><?php endif; ?>
  </section>
</div>
