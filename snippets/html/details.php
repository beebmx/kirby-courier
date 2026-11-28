<?php
$rows = Beebmx\KirbyCourier\Details::rows($items ?? []);
$total = filter_var($total ?? false, FILTER_VALIDATE_BOOL) ? array_key_last($rows) : null;
$title = trim((string) $slot);
?>
<?php if ($rows !== []): ?>
<table class="details" width="100%" cellpadding="0" cellspacing="0" role="presentation">
<?php if ($title !== ''): ?>
<tr>
<td class="details-title" colspan="2"><?= \Kirby\Cms\App::instance()->kirbytext($title, ['markdown' => ['inline' => true]]) ?></td>
</tr>
<?php endif ?>
<?php foreach ($rows as $index => $row): ?>
<tr>
<td class="details-label<?= $index === $total ? ' details-total' : '' ?>"><?= $row['label'] ?></td>
<td class="details-value<?= $index === $total ? ' details-total' : '' ?>" align="right"><?= $row['value'] ?></td>
</tr>
<?php endforeach ?>
</table>
<?php endif ?>
