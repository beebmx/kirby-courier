<table class="code" align="center" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td class="code-content" align="center">
@foreach (\Beebmx\KirbyCourier\Code::characters($slot) as $character)
@if ($character === ' ')
<span class="code-separator"></span>@else
<span class="code-character">{{ $character }}</span>@endif<!--
-->@endforeach
</td>
</tr>
</table>
