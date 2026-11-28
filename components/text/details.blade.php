@props([
    'items' => [],
])
@php
$rows = \Beebmx\KirbyCourier\Details::rows($items);
$title = trim((string) $slot);
@endphp
@if ($rows !== [])
@if ($title !== '')
<p>{!! \Kirby\Cms\App::instance()->kirbytext($title, ['markdown' => ['inline' => true]]) !!}</p>
@endif
<dl>
@foreach ($rows as $row)
<dt>{!! $row['label'] !!}</dt><dd>{!! $row['value'] !!}</dd>
@endforeach
</dl>
@endif
