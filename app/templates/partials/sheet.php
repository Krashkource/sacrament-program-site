<?php
/**
 * One program as a printed-looking page. Shared by the web page and the PDF so they always match.
 * Uses tables (not flexbox) because the PDF engine supports CSS 2.1 layout.
 *
 * @var array $program   programs row
 * @var list<array> $items
 * @var list<array> $announcements
 * @var bool $forPdf
 */
use SPM\Domain\Hymns;
use SPM\Domain\Programs;
use SPM\Core\Settings;

[$ward, $church] = Programs::heading($program);
// "Riverside 9th Ward" -> superscript ordinal suffix, as on printed programs.
$wardHtml = preg_replace('/(\d)(st|nd|rd|th)\b/', '$1<sup>$2</sup>', e($ward));
$placement = $program['announce_placement'] === 'bottom' ? 'bottom' : 'newpage';

$renderAnnouncements = static function (array $announcements, bool $forPdf): string {
    $out = '';
    foreach ($announcements as $a) {
        $out .= '<div class="ann"><h3>' . e($a['title']) . '</h3><div class="ann-body">' . $a['body_html'] . '</div>';
        if ($a['photo']) {
            $src = $forPdf ? SPM_ROOT . '/storage/uploads/' . $a['photo'] : url('/photo/' . $a['photo']);
            $out .= '<div class="ann-photo"><img src="' . e($src) . '" alt="' . e($a['photo_alt'] ?? '') . '"></div>';
        }
        $out .= '</div>';
    }
    return $out;
};
?>
<div class="sheet">
  <div class="sheet-head">
    <h1 class="ward"><?= $wardHtml ?></h1>
    <div class="church"><?= e($church) ?></div>
    <div class="meta">
      <div><?= e(long_date($program['meeting_date'])) ?></div>
      <?php if ($program['type'] === 'fast'): ?><div class="meeting-type">Fast and Testimony Meeting</div><?php endif; ?>
      <?php if ($program['presiding']): ?><div>Presiding &ndash; <?= e($program['presiding']) ?></div><?php endif; ?>
      <?php if ($program['conducting']): ?><div>Conducting &ndash; <?= e($program['conducting']) ?></div><?php endif; ?>
    </div>
  </div>
  <table class="rows" role="presentation"><colgroup><col class="cl"><col class="cr"></colgroup>
    <?php
    // A short light-grey divider goes between printed rows (never before the first one).
    $printed = 0;
    $sep = static function () use (&$printed): string {
        return $printed++ === 0 ? '' : '<tr class="sep" aria-hidden="true"><td colspan="2"><div class="rule"></div></td></tr>';
    };
    foreach ($items as $it):
        $type = $it['type'];
        $label = (string) ($it['label'] ?? '');
        $value = (string) ($it['value'] ?? '');
        if ($type === 'hymn') {
            $title = $value !== '' ? $value : (string) (Hymns::title((string) $it['book'], (int) $it['number']) ?? '');
            if ($title === '' && !$it['number']) { continue; }
            $ref = Hymns::reference($it['book'], $it['number'] ? (int) $it['number'] : null); ?>
      <?= $sep() ?><tr><td class="l"><?= e($label ?: 'Hymn') ?></td><td class="r"><?= e($title) ?><?php if ($ref): ?><br><span class="ref"><?= e($ref) ?></span><?php endif; ?></td></tr>
    <?php } elseif (in_array($type, ['center', 'business', 'sacrament'], true)) {
            $text = $type === 'center' ? ($value !== '' ? $value : $label) : $label;
            if ($text === '') { continue; } ?>
      <?= $sep() ?><tr><td class="c" colspan="2"><?= e($text) ?></td></tr>
    <?php } elseif ($type === 'testimonies') { ?>
      <?= $sep() ?><tr><td class="c testimonies" colspan="2"><span class="t-label"><?= e($label ?: 'Bearing of Testimonies') ?></span><?php if ($value !== ''): ?><br><span class="t-line"><?= e($value) ?></span><?php endif; ?></td></tr>
    <?php } elseif ($type === 'recitation') {
            if ($label === '') { continue; } ?>
      <?= $sep() ?><tr><td class="l wrap"><?= e($label) ?></td><td class="r"><?= e($value) ?></td></tr>
    <?php } elseif ($type === 'music') {
            if ($value === '' && ($it['extra'] ?? '') === '') { continue; } ?>
      <?= $sep() ?><tr><td class="l"><?= e($label ?: 'Musical Number') ?></td><td class="r"><?= e($value) ?><?php if (!empty($it['extra'])): ?><br><span class="ref"><?= e($it['extra']) ?></span><?php endif; ?></td></tr>
    <?php } else {
            if ($value === '') { continue; } ?>
      <?= $sep() ?><tr><td class="l"><?= e($label) ?></td><td class="r"><?= e($value) ?></td></tr>
    <?php }
    endforeach; ?>
  </table>
  <?php if ($announcements && $placement === 'bottom'): ?>
    <div class="announcements bottom"><h2>Announcements</h2><?= $renderAnnouncements($announcements, $forPdf) ?></div>
  <?php endif; ?>
  <?php if ($forPdf): ?><div class="print-note"><?= e(Settings::get('print_disclaimer')) ?></div><?php endif; ?>
</div>
<?php if ($announcements && $placement === 'newpage'): ?>
<div class="sheet sheet-announcements">
  <div class="announcements"><h2>Announcements</h2><?= $renderAnnouncements($announcements, $forPdf) ?></div>
  <?php if ($forPdf): ?><div class="print-note"><?= e(Settings::get('print_disclaimer')) ?></div><?php endif; ?>
</div>
<?php endif; ?>
