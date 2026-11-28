<x-courier::message :logo="$logo ?? null" :preheader="$preheader ?? null">
{{-- Greeting --}}
@if (! empty($greeting))
# {!! \Beebmx\KirbyCourier\Markdown::escape($greeting) !!}
@endif

{{-- Intro Lines --}}
@foreach ($introLines as $line)
@if ($line instanceof \Beebmx\KirbyCourier\Notification\Element)
<x-courier::element :element="$line" />
@else
{!! \Beebmx\KirbyCourier\Markdown::escape($line) !!}
@endif

@endforeach

{{-- Code --}}
@if (! empty($code))
<x-courier::code>
{{ $code }}
</x-courier::code>
@endif

{{-- Action Button --}}
@isset($actionText)
@php
$color = match ($level) {
    'success', 'error' => $level,
    default => 'primary',
};
@endphp
<x-courier::button :url="$actionUrl" :color="$color">
{{ $actionText }}
</x-courier::button>
@endisset

{{-- Outro Lines --}}
@foreach ($outroLines as $line)
@if ($line instanceof \Beebmx\KirbyCourier\Notification\Element)
<x-courier::element :element="$line" />
@else
{!! \Beebmx\KirbyCourier\Markdown::escape($line) !!}
@endif

@endforeach

{{-- Salutation --}}
@if (! empty($salutation))
{!! \Beebmx\KirbyCourier\Markdown::escape($salutation) !!}
@else
{{ option('beebmx.courier.message.salutation', 'Regards') }},
{{ option('beebmx.courier.message.brand_name', site()->title()->or('Courier')) }}
@endif

{{-- Subcopy --}}
@isset($actionText)
<x-slot:subcopy>
{{ option('beebmx.courier.message.notify', 'If you\'re having trouble clicking the button, copy and paste the URL below into your web browser') }}

<p class="break-all"><a href="{{ $actionUrl }}">{{ $displayableActionUrl }}</a></p>
</x-slot:subcopy>
@endisset
</x-courier::message>
