<?php

use Beebmx\KirbyCourier\Details;

beforeEach(function () {
    App();
});

it('returns no rows without items', function () {
    expect(Details::rows(null))->toBe([])
        ->and(Details::rows('Order'))->toBe([])
        ->and(Details::rows([]))->toBe([])
        ->and(Details::rows(['' => '', 'Empty' => null, '  ' => '  ']))->toBe([['label' => 'Empty', 'value' => '']]);
});

it('accepts labels and values', function () {
    expect(Details::rows(['Order' => '#1234', 'Items' => 3, 'Total' => 30.5]))->toBe([
        ['label' => 'Order', 'value' => '#1234'],
        ['label' => 'Items', 'value' => '3'],
        ['label' => 'Total', 'value' => '30.5'],
    ]);
});

it('accepts pairs to repeat a label', function () {
    expect(Details::rows([['Shirt', '$20'], ['Shirt', '$10'], ['label' => 'Total', 'value' => '$30']]))->toBe([
        ['label' => 'Shirt', 'value' => '$20'],
        ['label' => 'Shirt', 'value' => '$10'],
        ['label' => 'Total', 'value' => '$30'],
    ]);
});

it('accepts rows without a label or a value', function () {
    expect(Details::rows([['', 'A note'], ['label' => 'Gift']]))->toBe([
        ['label' => '', 'value' => 'A note'],
        ['label' => 'Gift', 'value' => ''],
    ]);
});

it('accepts a structure field', function () {
    expect(Details::rows(site()->homePage()->details()->toStructure()))->toBe([
        ['label' => 'Order', 'value' => '#1234'],
        ['label' => 'Total', 'value' => '$30.00'],
    ]);
});

it('renders the markdown and escapes the html', function () {
    expect(Details::rows(['**Order**' => '<b>Ana</b> & Co', 'Tracking' => '[Track it](https://example.com/t?a=1&b=2)']))->toBe([
        ['label' => '<strong>Order</strong>', 'value' => '&lt;b&gt;Ana&lt;/b&gt; &amp; Co'],
        ['label' => 'Tracking', 'value' => '<a href="https://example.com/t?a=1&amp;b=2">Track it</a>'],
    ]);
});
