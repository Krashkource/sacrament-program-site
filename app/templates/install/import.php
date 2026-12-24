<?php /* Installer step: optional imports. */ ?>
<h1>Import existing data (optional)</h1>
<p>Skip this step if you have no missionary list or older PDF programs to bring in.</p>
<form method="post" enctype="multipart/form-data" class="stack">
  <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
  <h2>Missionaries</h2>
  <label>Upload missionaries.csv <input type="file" name="csv" accept=".csv,text/csv"></label>
  <label>…or the path of the file on this server <input name="csv_path" maxlength="500" placeholder="/home/you/public_html/missionaries.csv"></label>
  <label class="check"><input type="checkbox" name="delete_csv" value="1" checked> Delete that file after importing (recommended if it is in a public web folder, where anyone could download it)</label>
  <h2>Old PDF programs</h2>
  <label>Folder on this server with the old PDFs <input name="pdf_folder" maxlength="500" placeholder="/home/you/public_html"></label>
  <p class="muted small">PDFs named like <code>2026.12.06-Program.pdf</code> are added to a read-only archive with their dates. You can also add them later in Settings → Advanced.</p>
  <button class="btn primary">Continue</button>
</form>
