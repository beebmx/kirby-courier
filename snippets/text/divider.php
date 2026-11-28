<?php $label = trim((string) $slot) ?>
<?php if ($label === ''): ?>
<hr>
<?php else: ?>
<p>--- <?= \Kirby\Cms\App::instance()->kirbytext($label, ['markdown' => ['inline' => true]]) ?> ---</p>
<?php endif ?>
