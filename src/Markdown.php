<?php

declare(strict_types=1);

namespace Beebmx\KirbyCourier;

use Stringable;

class Markdown
{
    public static function escape(string|Stringable|null $text): string
    {
        return str_replace(['<', '>'], ['&lt;', '&gt;'], (string) $text);
    }
}
