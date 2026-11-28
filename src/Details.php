<?php

declare(strict_types=1);

namespace Beebmx\KirbyCourier;

use Kirby\Cms\StructureObject;
use Stringable;

class Details
{
    /**
     * @return list<array{label: string, value: string}>
     */
    public static function rows(mixed $items): array
    {
        if (! is_iterable($items)) {
            return [];
        }

        $rows = [];
        $isList = is_array($items) && array_is_list($items);

        foreach ($items as $key => $item) {
            [$label, $value] = match (true) {
                $item instanceof StructureObject => [$item->content()->get('label')->value(), $item->content()->get('value')->value()],
                is_array($item) && array_key_exists('label', $item) => [$item['label'], $item['value'] ?? null],
                is_array($item) && array_is_list($item) => [$item[0] ?? null, $item[1] ?? null],
                $isList => [null, $item],
                default => [$key, $item],
            };

            $label = self::html($label);
            $value = self::html($value);

            if ($label !== '' || $value !== '') {
                $rows[] = ['label' => $label, 'value' => $value];
            }
        }

        return $rows;
    }

    protected static function html(mixed $text): string
    {
        $text = match (true) {
            is_string($text), $text instanceof Stringable => trim((string) $text),
            is_int($text), is_float($text) => (string) $text,
            default => '',
        };

        return $text === '' ? '' : trim((string) kirbytextinline(Markdown::escape($text)));
    }
}
