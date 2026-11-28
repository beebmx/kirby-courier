<?php
$rows = Beebmx\KirbyCourier\Details::rows($items ?? []);
$title = trim((string) $slot);
?>
<?php if ($rows !== []): ?>
<?php if ($title !== ''): ?>
<p><?= \Kirby\Cms\App::instance()->kirbytext($title, ['markdown' => ['inline' => true]]) ?></p>
<?php endif ?>
<dl>
<?php foreach ($rows as $row): ?>
<dt><?= $row['label'] ?></dt><dd><?= $row['value'] ?></dd>
<?php endforeach ?>
</dl>
<?php endif ?>
