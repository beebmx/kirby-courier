@props([
    'src' => null,
    'alt' => null,
    'width' => null,
    'url' => null,
    'align' => 'center',
])
@php
$image = \Beebmx\KirbyCourier\Image::from($src, $width, $alt);
$align = in_array($align, ['left', 'right'], true) ? $align : 'center';
$margin = ['left' => '0', 'center' => '0 auto', 'right' => '0 0 0 auto'][$align];
$caption = trim((string) $slot);
@endphp
@if ($image)
<table class="image" width="100%" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td class="image-content" align="{{ $align }}">
@if (! empty($url))<a href="{{ $url }}" target="_blank" rel="noopener">@endif<img src="{{ $image->url }}"@if ($image->width) width="{{ $image->width }}"@endif alt="{{ $image->alt }}" class="image-item" style="display: block; {{ $image->style() }} height: auto; margin: {{ $margin }}; border: 0; outline: none; text-decoration: none;">@if (! empty($url))</a>@endif
</td>
</tr>
@if ($caption !== '')
<tr>
<td class="image-caption" align="{{ $align }}">
{!! \Kirby\Cms\App::instance()->kirbytext($caption, ['markdown' => ['inline' => true]]) !!}
</td>
</tr>
@endif
</table>
@endif
