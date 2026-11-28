@props([
    'src' => null,
    'alt' => null,
    'width' => null,
    'url' => null,
])
@php
$image = \Beebmx\KirbyCourier\Image::from($src, $width, $alt);
$caption = trim((string) $slot);
@endphp
@if ($image)
<p>@if (! empty($url))<a href="{{ $url }}">@endif<img alt="{{ $image->alt }}">@if (! empty($url))</a>@endif</p>
@if ($caption !== '')
<p>{!! \Kirby\Cms\App::instance()->kirbytext($caption, ['markdown' => ['inline' => true]]) !!}</p>
@endif
@endif
