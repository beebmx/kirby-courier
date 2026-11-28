@props([
    'url',
    'color' => 'primary',
    'align' => 'center',
])
@php($align = in_array($align, ['left', 'right'], true) ? $align : 'center')
{{-- The cell has the color and the padding for Outlook on Windows (mso-padding-alt), which ignores the padding of links --}}
<table class="action" align="{{ $align }}" width="100%" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td align="{{ $align }}">
<table class="button-table" border="0" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td class="button-cell button-cell-{{ $color }}" align="center">
<a href="{{ $url }}" class="button button-{{ $color }}" target="_blank" rel="noopener">{!! \Kirby\Cms\App::instance()->kirbytext(trim((string) $slot), ['markdown' => ['inline' => true]]) !!}</a>
</td>
</tr>
</table>
</td>
</tr>
</table>
