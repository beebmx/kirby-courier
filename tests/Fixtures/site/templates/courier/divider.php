<?php snippet('courier/message', slots: true) ?>
<?php slot('body') ?>
Before the divider
<?php snippet('courier/divider', ['space' => $space ?? null], slots: true) ?>
<?= $label ?? '' ?>
<?php endsnippet() ?>
After the divider
<?php endslot() ?>
<?php endsnippet() ?>
