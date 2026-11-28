<x-courier::message :logo="$logo ?? null" :preheader="$preheader ?? null">
# Hello Courier

The body of your courier message.

<x-courier::button :url="''">
Button
</x-courier::button>

Thanks,
{{ site()->title() }}
</x-courier::message>
