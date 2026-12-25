<?php /* Time zone menu, grouped by region. @var string $selected */ ?>
<select name="timezone">
<?php if (!\SPM\Core\Clock::isZone($selected)): ?><option selected><?= e($selected) ?></option><?php endif; ?>
<?php foreach (\SPM\Core\Clock::zonesByRegion() as $region => $zones): ?>
  <optgroup label="<?= e($region) ?>">
<?php foreach ($zones as $name => $place): ?>
    <option value="<?= e($name) ?>"<?= $name === $selected ? ' selected' : '' ?>><?= e($place) ?></option>
<?php endforeach; ?>
  </optgroup>
<?php endforeach; ?>
</select>
