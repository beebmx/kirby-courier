<?php
$align = in_array($align ?? null, ['left', 'right'], true) ? $align : 'center';
$color = esc($color ?? 'primary', 'attr');
?>
<?php /* The cell has the color and the padding for Outlook on Windows (mso-padding-alt), which ignores the padding of links */ ?>
<table class="action" align="<?= $align ?>" width="100%" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td align="<?= $align ?>">
<table class="button-table" border="0" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td class="button-cell button-cell-<?= $color ?>" align="center">
<a href="<?= esc($url, 'attr') ?>" class="button button-<?= $color ?>" target="_blank" rel="noopener"><?= \Kirby\Cms\App::instance()->kirbytext(trim((string) $slot), ['markdown' => ['inline' => true]]) ?></a>
</td>
</tr>
</table>
</td>
</tr>
</table>
