<?php
/** @var list<array> $missionaries */
?>
<section class="panel">
  <h2 class="panel-title"><?= e(\SPM\Domain\Missionaries::title()) ?></h2>
  <?php if (!$missionaries): ?>
    <p class="empty">No missionaries are listed right now.</p>
  <?php else: ?>
  <div class="table-wrap">
  <table class="list">
    <thead><tr><th>Name</th><th>Mission</th><th>Departed</th><th>Returns</th><th>Email</th></tr></thead>
    <tbody>
    <?php foreach ($missionaries as $m): ?>
      <tr>
        <td data-h="Name"><?= e($m['name']) ?></td>
        <td data-h="Mission"><?= e($m['mission'] ?? '') ?></td>
        <td data-h="Departed"><?= $m['departure_date'] ? e(month_year($m['departure_date'])) : '' ?></td>
        <td data-h="Returns"><?= $m['return_date'] ? e(month_year($m['return_date'])) : '' ?></td>
        <td data-h="Email"><?php if ($m['email']): ?><a class="em" href="#" data-m="<?= e(base64_encode(strrev($m['email']))) ?>">Show email</a><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <?php endif; ?>
</section>
