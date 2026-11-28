<?php
$space = is_numeric($space ?? null) ? max(0, min(200, (int) $space)) : 24;
$label = trim((string) $slot);
?>
<table class="divider" width="100%" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<?php if ($label === ''): ?>
<td class="divider-content" style="padding: <?= $space ?>px 0;">
<table width="100%" cellpadding="0" cellspacing="0" role="presentation"><tr><td class="divider-line" height="1" bgcolor="#e2e8f0" style="font-size: 1px; line-height: 1px; height: 1px;">&nbsp;</td></tr></table>
</td>
<?php else: ?>
<td class="divider-content" width="50%" valign="middle" style="padding: <?= $space ?>px 0;">
<table width="100%" cellpadding="0" cellspacing="0" role="presentation"><tr><td class="divider-line" height="1" bgcolor="#e2e8f0" style="font-size: 1px; line-height: 1px; height: 1px;">&nbsp;</td></tr></table>
</td>
<td class="divider-label" valign="middle" style="white-space: nowrap;"><?= \Kirby\Cms\App::instance()->kirbytext($label, ['markdown' => ['inline' => true]]) ?></td>
<td class="divider-content" width="50%" valign="middle" style="padding: <?= $space ?>px 0;">
<table width="100%" cellpadding="0" cellspacing="0" role="presentation"><tr><td class="divider-line" height="1" bgcolor="#e2e8f0" style="font-size: 1px; line-height: 1px; height: 1px;">&nbsp;</td></tr></table>
</td>
<?php endif ?>
</tr>
</table>
