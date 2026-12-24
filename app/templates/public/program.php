<?php
/** @var array $program @var list<array> $items @var list<array> $announcements @var ?array $preview */
use SPM\Domain\Programs;
$pdfUrl = isset($preview) ? $preview['pdf'] : url('/program/' . $program['meeting_date'] . '/pdf');
?>
<div class="program-tools">
  <a class="btn" href="<?= e(isset($preview) ? $preview['back'] : url('/?list')) ?>">&larr; <?= isset($preview) ? 'Back to editor' : 'All programs' ?></a>
  <a class="btn primary" href="<?= e($pdfUrl) ?>" download="<?= e(Programs::pdfName($program)) ?>">Download PDF</a>
</div>
<?php if (isset($preview)): ?><p class="preview-note">Preview<?= $program['status'] !== 'published' ? ' — this program is not published yet' : '' ?></p><?php endif; ?>
<div class="paper-wrap">
  <article class="paper"<?php if (!empty($bg)): ?> style="--paper-bg:url('<?= e(\SPM\Domain\Backgrounds::url($bg, true)) ?>')"<?php endif; ?>>
    <?= partial('partials/sheet', ['program' => $program, 'items' => $items, 'announcements' => $announcements, 'forPdf' => false]) ?>
  </article>
</div>
