<x-courier::message>
Before the details
<x-courier::details :items="$items ?? []" :total="$total ?? false">
{{ $title ?? '' }}
</x-courier::details>
After the details
</x-courier::message>
