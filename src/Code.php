<?php

declare(strict_types=1);

namespace Beebmx\KirbyCourier;

use Stringable;

class Code
{
    public static function text(string|Stringable|null $slot): string
    {
        $text = html_entity_decode(strip_tags((string) $slot), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * @return list<string>
     */
    public static function characters(string|Stringable|null $slot): array
    {
        $text = self::text($slot);

        return $text === '' ? [] : mb_str_split($text);
    }
}
