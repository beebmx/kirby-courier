<?php

use Beebmx\KirbyCourier\Markdown;

it('escapes the html tags', function () {
    expect(Markdown::escape('<script>alert(1)</script> <b>bold</b>'))
        ->toBe('&lt;script&gt;alert(1)&lt;/script&gt; &lt;b&gt;bold&lt;/b&gt;');
});

it('keeps the markdown and the urls of the links', function () {
    expect(Markdown::escape('**Read** the [docs](https://example.com/?a=1&b=2) & "more"'))
        ->toBe('**Read** the [docs](https://example.com/?a=1&b=2) & "more"');
});

it('accepts empty and stringable values', function () {
    $text = new class implements Stringable
    {
        public function __toString(): string
        {
            return '<i>Hi</i>';
        }
    };

    expect(Markdown::escape(null))->toBe('')
        ->and(Markdown::escape($text))->toBe('&lt;i&gt;Hi&lt;/i&gt;');
});
