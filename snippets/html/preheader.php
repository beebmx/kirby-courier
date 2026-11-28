<?php /* The filler keeps the inbox from adding the beginning of the body after the preview text */ ?>
<?php $preheader = Beebmx\KirbyCourier\Text::line(\Kirby\Cms\App::instance()->kirbytext(trim((string) $slot), ['markdown' => ['inline' => true]])) ?>
<?php if ($preheader !== ''): ?>
<div class="preheader" style="display: none; max-height: 0; max-width: 0; overflow: hidden; opacity: 0; mso-hide: all; font-size: 1px; line-height: 1px; color: transparent;"><?= esc($preheader) ?><?= str_repeat('&#847;&zwnj;&nbsp;', 90) ?></div>
<?php endif ?>
