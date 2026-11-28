<tr>
<td class="header">
<a href="<?= esc($url, 'attr') ?>" style="display: inline-block;">
<?php if (trim($slot) === 'Site Title' || trim($slot) === 'Courier'): ?>
<img src="<?= esc(Beebmx\KirbyCourier\Url::absolute(asset('media/plugins/beebmx/kirby-courier/logo-400.png')->url()), 'attr') ?>" class="logo" alt="Kirby Courier">
<?php else: ?>
<?= $slot ?>
<?php endif ?>
</a>
</td>
</tr>
