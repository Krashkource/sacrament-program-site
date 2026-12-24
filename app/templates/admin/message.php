<?php /* Plain message page for the admin area. */ ?>
<div class="panel narrow">
  <h1><?= e($title) ?></h1>
  <p><?= e($message) ?></p>
  <p><a class="btn" href="<?= e(admin_url()) ?>">Back to the dashboard</a></p>
</div>
