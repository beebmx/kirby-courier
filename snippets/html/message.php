<?php
/**
 * @var string $logo
 * @var string $preheader
 */
?>
<?php snippet('courier/layout', slots: true) ?>

<?php /*-- Preheader --*/ ?>
<?php $preheader = $slots->preheader() ?? esc((string) ($preheader ?? '')) ?>
<?php if (trim((string) $preheader) !== ''): ?>
<?php slot('preheader') ?>
<?php snippet('courier/preheader', slots: true) ?>
<?= $preheader ?>
<?php endsnippet() ?>
<?php endslot() ?>
<?php endif ?>

<?php /*-- Header --*/ ?>
<?php slot('header') ?>
<?php snippet('courier/header', ['url' => Beebmx\KirbyCourier\Url::absolute(site()->url())], slots: true) ?>
<?php if(is_string($logo ?? null)): ?>
<img src="<?= esc($logo, 'attr') ?>" class="logo" alt="<?= esc(site()->title()->or('Courier'), 'attr') ?>">
<?php else: ?>
<?= site()->title()->or('Courier') ?>
<?php endif ?>
<?php endsnippet() ?>
<?php endslot() ?>

<?php /*-- Body --*/ ?>
<?php slot('body') ?>
<?= $slots->body() ?>
<?php endslot() ?>

<?php /*-- Subcopy --*/ ?>
<?php if ($subcopy = $slots->subcopy()): ?>
<?php slot('subcopy') ?>
<?php snippet('courier/subcopy', slots: true) ?>
<?= $subcopy ?>
<?php endsnippet() ?>
<?php endslot() ?>
<?php endif ?>

<?php /*-- Footer --*/ ?>
<?php slot('footer') ?>
<?php snippet('courier/footer', slots: true) ?>
© <?= date('Y') ?> <?= site()->title()->or('Courier') ?>. <?= option('beebmx.courier.message.rights', 'All rights reserved.') ?>
<?php endsnippet() ?>
<?php endslot() ?>

<?php endsnippet() ?>
