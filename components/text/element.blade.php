@props(['element' => null])
{{-- Renders an element of a notification (image, details or divider), its content is escaped as the lines --}}
@if ($element instanceof \Beebmx\KirbyCourier\Notification\Element)
@if ($element->type === 'image')
<x-courier::image :src="$element->data['src'] ?? null" :alt="$element->data['alt'] ?? null" :width="$element->data['width'] ?? null" :url="$element->data['url'] ?? null" :align="$element->data['align'] ?? 'center'">
{!! \Beebmx\KirbyCourier\Markdown::escape($element->slot) !!}
</x-courier::image>
@elseif ($element->type === 'details')
<x-courier::details :items="$element->data['items'] ?? []" :total="$element->data['total'] ?? false">
{!! \Beebmx\KirbyCourier\Markdown::escape($element->slot) !!}
</x-courier::details>
@elseif ($element->type === 'divider')
<x-courier::divider :space="$element->data['space'] ?? 24">
{!! \Beebmx\KirbyCourier\Markdown::escape($element->slot) !!}
</x-courier::divider>
@endif
@endif
