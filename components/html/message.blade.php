@props(['logo' => null, 'preheader' => null])
<x-courier::layout>
{{-- Preheader --}}
@if (trim((string) $preheader) !== '')
<x-slot:preheader>
<x-courier::preheader>
{{ $preheader }}
</x-courier::preheader>
</x-slot:preheader>
@endif

{{-- Header --}}
<x-slot:header>
<x-courier::header :url="\Beebmx\KirbyCourier\Url::absolute(site()->url())">
@if(is_string($logo))
<img src="{{ $logo }}" class="logo" alt="{{ site()->title()->or('Courier') }}">
@else
<?= site()->title()->or('Courier') ?>
@endif
</x-courier::header>
</x-slot:header>

{{-- Body --}}
{{ $slot }}

{{-- Subcopy --}}
@isset($subcopy)
<x-slot:subcopy>
<x-courier::subcopy>
{{ $subcopy }}
</x-courier::subcopy>
</x-slot:subcopy>
@endisset

{{-- Footer --}}
<x-slot:footer>
<x-courier::footer>
© {{ date('Y') }} {{ site()->title()->or('Courier') }}. {{ option('beebmx.courier.message.rights', 'All rights reserved.') }}
</x-courier::footer>
</x-slot:footer>
</x-courier::layout>
