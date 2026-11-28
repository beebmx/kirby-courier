<x-courier::message>
Before the image
<x-courier::image :src="$src ?? null" :alt="$alt ?? null" :width="$width ?? null" :url="$url ?? null" :align="$align ?? 'center'">
{{ $caption ?? '' }}
</x-courier::image>
After the image
</x-courier::message>
