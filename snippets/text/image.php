<?php
$image = Beebmx\KirbyCourier\Image::from($src ?? null, $width ?? null, $alt ?? null);
$caption = trim((string) $slot);
?>
<?php if ($image): ?>
<p><?php if (! empty($url)): ?><a href="<?= esc($url, 'attr') ?>"><?php endif ?><img alt="<?= esc($image->alt, 'attr') ?>"><?php if (! empty($url)): ?></a><?php endif ?></p>
<?php if ($caption !== ''): ?>
<p><?= \Kirby\Cms\App::instance()->kirbytext($caption, ['markdown' => ['inline' => true]]) ?></p>
<?php endif ?>
<?php endif ?>
