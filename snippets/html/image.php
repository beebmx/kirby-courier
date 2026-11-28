<?php
$image = Beebmx\KirbyCourier\Image::from($src ?? null, $width ?? null, $alt ?? null);
$align = in_array($align ?? null, ['left', 'right'], true) ? $align : 'center';
$margin = ['left' => '0', 'center' => '0 auto', 'right' => '0 0 0 auto'][$align];
$caption = trim((string) $slot);
?>
<?php if ($image): ?>
<table class="image" width="100%" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td class="image-content" align="<?= $align ?>">
<?php if (! empty($url)): ?><a href="<?= esc($url, 'attr') ?>" target="_blank" rel="noopener"><?php endif ?><img src="<?= esc($image->url, 'attr') ?>"<?php if ($image->width): ?> width="<?= $image->width ?>"<?php endif ?> alt="<?= esc($image->alt, 'attr') ?>" class="image-item" style="display: block; <?= $image->style() ?> height: auto; margin: <?= $margin ?>; border: 0; outline: none; text-decoration: none;"><?php if (! empty($url)): ?></a><?php endif ?>
</td>
</tr>
<?php if ($caption !== ''): ?>
<tr>
<td class="image-caption" align="<?= $align ?>">
<?= \Kirby\Cms\App::instance()->kirbytext($caption, ['markdown' => ['inline' => true]]) ?>
</td>
</tr>
<?php endif ?>
</table>
<?php endif ?>
