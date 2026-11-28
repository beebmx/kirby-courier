<?php

use Beebmx\KirbyCourier\Text;

it('returns an empty string without content', function () {
    expect(Text::fromHtml(null))->toBe('')
        ->and(Text::fromHtml(''))->toBe('')
        ->and(Text::fromHtml("  \n "))->toBe('');
});

it('separates the paragraphs with an empty line', function () {
    expect(Text::fromHtml("<h1>Title</h1>\n<p>First\nline<br>Second line</p><p>Other</p>"))
        ->toBe("Title\n\nFirst line\nSecond line\n\nOther");
});

it('decodes the html entities', function () {
    expect(Text::fromHtml('<p>Use &lt;b&gt; &amp; &quot;quotes&quot; ñ</p>'))
        ->toBe('Use <b> & "quotes" ñ');
});

it('keeps the url of the links', function () {
    expect(Text::fromHtml('<a href="https://example.com/a?b=1&amp;c=2">our site</a>'))
        ->toBe('our site (https://example.com/a?b=1&c=2)')
        ->and(Text::fromHtml('<a href="https://example.com/">https://example.com</a>'))
        ->toBe('https://example.com/')
        ->and(Text::fromHtml('<a href="https://example.com">example.com</a>'))
        ->toBe('https://example.com')
        ->and(Text::fromHtml('<a href="mailto:hi@example.com">hi@example.com</a>'))
        ->toBe('hi@example.com')
        ->and(Text::fromHtml('<a href="mailto:hi@example.com">Write us</a>'))
        ->toBe('Write us (hi@example.com)')
        ->and(Text::fromHtml('<a href="#top">Top</a>'))
        ->toBe('Top')
        ->and(Text::fromHtml('<a href="https://example.com"></a>'))
        ->toBe('https://example.com');
});

it('uses the alternative text of the images', function () {
    expect(Text::fromHtml('<img src="logo.png" alt="Kirby">: https://example.com'))
        ->toBe('Kirby: https://example.com')
        ->and(Text::fromHtml('<a href="https://example.com"><img src="logo.png" alt="Kirby"></a>'))
        ->toBe('Kirby (https://example.com)')
        ->and(Text::fromHtml('<img src="pixel.gif">'))
        ->toBe('');
});

it('adds bullets to the lists', function () {
    expect(Text::fromHtml('<ul><li>One</li><li>Two<ul><li>Nested</li></ul></li></ul>'))
        ->toBe("- One\n- Two\n  - Nested")
        ->and(Text::fromHtml('<ol start="3"><li>Three</li><li>Four<br>more</li></ol>'))
        ->toBe("3. Three\n4. Four\n   more");
});

it('aligns the cells of the tables', function () {
    $table = <<<'HTML'
    <table>
    <thead><tr><th>Item</th><th style="text-align: center;">Qty</th><th align="right">Price</th></tr></thead>
    <tbody>
    <tr><td>Shirt</td><td style="text-align: center;">2</td><td align="right">$20</td></tr>
    <tr><td>Hat</td><td style="text-align: center;">10</td><td align="right">$5</td></tr>
    </tbody>
    </table>
    HTML;

    expect(Text::fromHtml($table))->toBe(implode("\n", [
        'Item  | Qty | Price',
        '------|-----|------',
        'Shirt |  2  |   $20',
        'Hat   | 10  |    $5',
    ]));
});

it('renders the layout tables as paragraphs', function () {
    expect(Text::fromHtml('<table role="presentation"><tr><td><p>One</p></td></tr><tr><td><p>Two</p></td></tr></table>'))
        ->toBe("One\n\nTwo");
});

it('quotes the blockquotes', function () {
    expect(Text::fromHtml('<blockquote><p>First</p><p>Second</p></blockquote>'))
        ->toBe("> First\n>\n> Second");
});

it('keeps the whitespace of the preformatted text', function () {
    expect(Text::fromHtml("<p>Code:</p><pre><code>if (true) {\n    return;\n}</code></pre>"))
        ->toBe("Code:\n\nif (true) {\n    return;\n}");
});

it('renders the horizontal rules', function () {
    expect(Text::fromHtml('<p>Before</p><hr><p>After</p>'))->toBe("Before\n\n---\n\nAfter");
});

it('skips the hidden content', function () {
    expect(Text::fromHtml('<div style="display: none; max-height: 0;">Preview</div><p hidden>Hidden</p><style>p {}</style><p>Visible</p>'))
        ->toBe('Visible');
});

it('aligns the definitions after the longest term', function () {
    expect(Text::fromHtml('<dl><dt>Order</dt><dd>#1234</dd><dt>Customer:</dt><dd>Ana <a href="https://example.com">site</a></dd><dt></dt><dd>A note</dd><dt>Gift</dt><dd></dd></dl>'))
        ->toBe(implode("\n", [
            'Order:    #1234',
            'Customer: Ana site (https://example.com)',
            '          A note',
            'Gift:',
        ]))
        ->and(Text::fromHtml('<dl></dl>'))
        ->toBe('');
});

it('returns the plain text in a single line', function () {
    expect(Text::line("<p>Your <strong>order</strong>\nshipped</p><p>Track it</p>"))
        ->toBe('Your order shipped Track it')
        ->and(Text::line(null))
        ->toBe('');
});

it('joins the sections with an empty line', function () {
    $slot = new class implements Stringable
    {
        public function __toString(): string
        {
            return '<p>Footer</p>';
        }
    };

    expect(Text::join('<p>Header</p>', null, '', '<p>Body</p>', $slot))
        ->toBe("Header\n\nBody\n\nFooter");
});
