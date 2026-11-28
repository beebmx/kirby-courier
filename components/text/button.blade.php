@props(['url'])
<p>{!! \Kirby\Cms\App::instance()->kirbytext(trim((string) $slot), ['markdown' => ['inline' => true]]) !!}: {{ $url }}</p>
