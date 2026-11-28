@php($label = trim((string) $slot))
@if ($label === '')
<hr>
@else
<p>--- {!! \Kirby\Cms\App::instance()->kirbytext($label, ['markdown' => ['inline' => true]]) !!} ---</p>
@endif
