<?php
/**
 * PDF wrapper around the shared sheet. Dompdf reads this HTML.
 * @var array $program @var list<array> $items @var list<array> $announcements @var ?string $bgPath
 */
?><!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><title><?= e(long_date($program['meeting_date'])) ?></title>
<style>
  @page { size: letter; margin: 0; }
  body { margin: 0; font-family: "DejaVu Serif", serif; color: #1b1b1f; }
  .bg { position: fixed; top: 0; left: 0; width: 8.5in; height: 11in; z-index: -1; }
  .sheet { padding: 0.7in 0.95in 0.75in; }
  .sheet-announcements { page-break-before: always; }
  .sheet-head { text-align: center; margin-bottom: 14pt; }
  h1.ward { font-size: 26pt; font-weight: normal; margin: 0; }
  h1.ward sup { font-size: 14pt; }
  .church { font-size: 11pt; margin: 2pt 0 16pt; }
  .meta { font-size: 14pt; line-height: 1.5; }
  .meeting-type { font-style: italic; }
  table.rows { width: 100%; border-collapse: collapse; font-size: 14pt; table-layout: fixed; }
  table.rows td { padding: 3pt 0; vertical-align: top; }
  tr.sep td { padding: 0; }
  .rule { width: 75%; margin: 1pt auto; border-top: 0.8pt solid #ababab; height: 0; font-size: 0; line-height: 0; }
  col.cl { width: 42%; } col.cr { width: 58%; }
  td.r { text-align: right; padding-left: 18pt; }
  td.c { text-align: center; padding: 5pt 0; }
  td.testimonies .t-label { font-weight: bold; }
  td.testimonies .t-line { font-size: 12pt; font-style: italic; }
  .ref { font-size: 11pt; color: #2f3542; }
  .announcements h2 { text-align: center; font-size: 18pt; font-weight: normal; margin: 0 0 12pt; }
  .announcements.bottom { margin-top: 18pt; }
  .announcements.bottom h2 { font-size: 15pt; }
  .ann { margin-bottom: 14pt; font-size: 12pt; }
  .ann h3 { font-size: 13.5pt; margin: 0 0 4pt; }
  .ann-body p { margin: 0 0 5pt; }
  .ann-body .align-center { text-align: center; }
  .ann-body ul, .ann-body ol { margin: 0 0 5pt 18pt; padding: 0; }
  .ann-body a { color: #1e3a8a; }
  .ann-photo { text-align: center; margin-top: 6pt; }
  .ann-photo img { max-width: 6.3in; max-height: 3.6in; }
  .ann-body, .ann h3 { font-family: "DejaVu Sans", sans-serif; }
  .print-note { position: fixed; bottom: 0.32in; left: 0; right: 0; text-align: center; font-size: 7.5pt; color: #333; }
</style></head>
<body>
<?php if ($bgPath): ?><img class="bg" src="<?= e($bgPath) ?>" alt=""><?php endif; ?>
<?= partial('partials/sheet', ['program' => $program, 'items' => $items, 'announcements' => $announcements, 'forPdf' => true]) ?>
</body></html>
