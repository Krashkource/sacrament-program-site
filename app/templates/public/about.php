<?php
use SPM\Core\Settings;
$owner = Settings::get('copyright_name');
?>
<section class="panel prose">
  <h2 class="panel-title">About this site</h2>
  <p><?= str_replace('ChurchofJesusChrist.org', '<a href="https://www.churchofjesuschrist.org" target="_blank" rel="noopener">ChurchofJesusChrist.org</a>', e(Settings::disclaimer())) ?></p>
  <p>Programs are posted the week of each meeting. Download any program as a PDF to save or print it.</p>
  <h3>Software</h3>
  <p>This site runs <a href="<?= e(SPM_SOURCE_URL) ?>" target="_blank" rel="noopener noreferrer"><?= e(SPM_NAME) ?></a>,
    source-available software, copyright © 2026 <?= e(SPM_AUTHOR) ?>, licensed under the
    <a href="https://polyformproject.org/licenses/noncommercial/1.0.0" target="_blank" rel="noopener noreferrer">PolyForm Noncommercial License 1.0.0</a>.
    It may not be used commercially. Charging for installation, setup, hosting, customization or support of this software is
    commercial use and is not permitted. Volunteers may help congregations free of charge.</p>
  <p>It includes Quill (BSD-3-Clause) and Dompdf (LGPL-2.1) with its components; see THIRD_PARTY_NOTICES.md in the source.</p>
  <?php if ($owner !== ''): ?><p>This website is looked after by <?= e($owner) ?>.</p><?php endif; ?>
</section>
