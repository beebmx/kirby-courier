<?php snippet('courier/message', slots: true) ?>
<?php slot('body') ?>
Before the details
<?php snippet('courier/details', ['items' => $items ?? [], 'total' => $total ?? false], slots: true) ?>
<?= $title ?? '' ?>
<?php endsnippet() ?>
After the details
<?php endslot() ?>
<?php endsnippet() ?>
