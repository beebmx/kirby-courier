<?php use Beebmx\KirbyCourier\Code; ?>
<table class="code" align="center" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td class="code-content" align="center">
<?php foreach (Code::characters($slot) as $character): ?>
<?php if ($character === ' '): ?>
<span class="code-separator"></span><?php else: ?>
<span class="code-character"><?= esc($character) ?></span><?php endif ?><!--
--><?php endforeach ?>
</td>
</tr>
</table>
