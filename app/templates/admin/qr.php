<?php /** @var string $url @var string $preview @var array $kinds */ ?>
<h1>QR code</h1>
<div class="grid2">
  <section class="panel">
    <p>This code opens <strong><?= e($url) ?></strong>, the public home page, which always opens the current program.</p>
    <div class="qr-box"><?= $preview ?></div>
    <p class="muted small">Wrong address? Set the public address in Settings → Site.</p>
  </section>
  <section class="panel">
    <h2>Download</h2>
    <table class="tbl">
      <?php foreach ($kinds as $kind => $label): ?>
      <tr><td><?= e($label) ?></td><td class="r nowrap">
        <?php if ($kind === 'code'): ?>
          <a class="btn small" href="<?= e(admin_url('qr/code?format=png')) ?>">PNG</a>
          <a class="btn small" href="<?= e(admin_url('qr/code?format=svg')) ?>">SVG</a>
        <?php else: ?>
          <a class="btn small" href="<?= e(admin_url('qr/' . $kind . '?format=pdf')) ?>">PDF</a>
          <a class="btn small" href="<?= e(admin_url('qr/' . $kind . '?format=png')) ?>">PNG (300 dpi)</a>
        <?php endif; ?>
      </td></tr>
      <?php endforeach; ?>
    </table>
    <p class="muted small">Print at 100% (“actual size”) on letter paper. Every printout includes the note that it is not an official Church publication.</p>
  </section>
</div>
