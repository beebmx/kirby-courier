<?php

use Beebmx\KirbyCourier\Code;

it('returns the code as plain text', function () {
    expect(Code::text("\n 123 456 \n"))->toBe('123 456')
        ->and(Code::text('<strong>AB</strong>  &amp; CD'))->toBe('AB & CD')
        ->and(Code::text(null))->toBe('');
});

it('splits the code in characters', function () {
    expect(Code::characters('123 456'))->toBe(['1', '2', '3', ' ', '4', '5', '6'])
        ->and(Code::characters('ñ&amp;é'))->toBe(['ñ', '&', 'é'])
        ->and(Code::characters(''))->toBe([]);
});

it('accepts stringable slots', function () {
    $slot = new class implements Stringable
    {
        public function __toString(): string
        {
            return "\nABC\n";
        }
    };

    expect(Code::characters($slot))->toBe(['A', 'B', 'C']);
});
