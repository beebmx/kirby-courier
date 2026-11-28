<?php snippet('courier/message', slots: true) ?>
<?php slot('body') ?>
Before the image
<?php snippet('courier/image', ['src' => $src ?? null, 'alt' => $alt ?? null, 'width' => $width ?? null, 'url' => $url ?? null, 'align' => $align ?? null], slots: true) ?>
<?= $caption ?? '' ?>
<?php endsnippet() ?>
After the image
<?php endslot() ?>
<?php endsnippet() ?>
