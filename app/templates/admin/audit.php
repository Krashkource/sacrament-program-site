<?php /** @var list<array> $rows @var int $page @var bool $more */ ?>
<h1>Activity log</h1>
<div class="panel">
<table class="tbl">
  <thead><tr><th>When</th><th>Who</th><th>What</th><th>Item</th><th>Details</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><?= e(\SPM\Core\Clock::display($r['created_at'])) ?></td><td><?= e($r['user_name'] ?? '—') ?></td><td><?= e($r['action']) ?></td>
      <td><?= e($r['subject'] ?? '') ?></td><td><?= e($r['detail'] ?? '') ?></td></tr>
  <?php endforeach; ?>
  </tbody>
</table>
<div class="row">
  <?php if ($page > 1): ?><a class="btn" href="<?= e(admin_url('audit?page=' . ($page - 1))) ?>">Newer</a><?php endif; ?>
  <?php if ($more): ?><a class="btn" href="<?= e(admin_url('audit?page=' . ($page + 1))) ?>">Older</a><?php endif; ?>
</div>
</div>
