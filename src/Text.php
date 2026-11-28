<?php

declare(strict_types=1);

namespace Beebmx\KirbyCourier;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use Stringable;

class Text
{
    protected const array BLOCKS = [
        'address', 'article', 'aside', 'center', 'dd', 'details', 'div', 'dl', 'dt', 'fieldset',
        'figcaption', 'figure', 'footer', 'form', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'header', 'main', 'nav', 'p', 'section', 'summary',
    ];

    protected const array SKIP = ['head', 'noscript', 'script', 'style', 'template', 'title'];

    protected const string SPACE = "\u{E000}";

    public static function fromHtml(string|Stringable|null $html): string
    {
        $html = trim((string) $html);

        if ($html === '') {
            return '';
        }

        $document = new DOMDocument;
        $errors = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8"?><body>'.$html.'</body>', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($errors);

        $body = $document->getElementsByTagName('body')->item(0);

        return $body === null
            ? ''
            : str_replace(self::SPACE, ' ', self::normalize(self::children($body)));
    }

    public static function line(string|Stringable|null $html): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', self::fromHtml($html)));
    }

    public static function join(string|Stringable|null ...$sections): string
    {
        return implode("\n\n", array_filter(
            array_map(self::fromHtml(...), $sections),
            fn (string $section) => $section !== ''
        ));
    }

    protected static function children(DOMNode $node): string
    {
        $text = '';

        foreach ($node->childNodes as $child) {
            $text .= self::node($child);
        }

        return $text;
    }

    protected static function node(DOMNode $node): string
    {
        if ($node instanceof DOMText) {
            return (string) preg_replace('/[ \t\r\n\f]+/', ' ', $node->data);
        }

        if (! $node instanceof DOMElement || self::isHidden($node)) {
            return '';
        }

        $tag = strtolower($node->tagName);

        return match (true) {
            in_array($tag, self::SKIP, true) => '',
            $tag === 'br' => "\n",
            $tag === 'hr' => self::block('---'),
            $tag === 'a' => self::link($node),
            $tag === 'img' => trim($node->getAttribute('alt')),
            $tag === 'pre' => self::block(self::preformatted($node)),
            $tag === 'blockquote' => self::block(self::quote($node)),
            $tag === 'ul', $tag === 'ol' => self::block(self::list($node)),
            $tag === 'li' => self::block(self::children($node)),
            $tag === 'table' => self::block(self::table($node)),
            $tag === 'dl' => self::block(self::definitions($node)),
            in_array($tag, self::BLOCKS, true) => self::block(self::children($node)),
            default => self::children($node),
        };
    }

    protected static function block(string $text): string
    {
        return "\n\n".$text."\n\n";
    }

    protected static function normalize(string $text): string
    {
        $lines = array_map(fn (string $line) => trim($line, " \t"), explode("\n", $text));

        return trim((string) preg_replace("/\n{3,}/", "\n\n", implode("\n", $lines)), "\n");
    }

    protected static function inline(DOMNode $node): string
    {
        return trim((string) preg_replace('/\s*\n\s*/', ' ', self::normalize(self::children($node))));
    }

    protected static function isHidden(DOMElement $element): bool
    {
        return $element->hasAttribute('hidden')
            || preg_match('/display\s*:\s*none/i', $element->getAttribute('style')) === 1;
    }

    protected static function link(DOMElement $link): string
    {
        $label = self::inline($link);
        $href = trim($link->getAttribute('href'));

        if ($href === '' || str_starts_with($href, '#') || str_starts_with(strtolower($href), 'javascript:')) {
            return $label;
        }

        $address = (string) preg_replace('/^(mailto|tel):/i', '', $href);
        $isContact = $address !== $href;

        if ($label === '') {
            return $isContact ? $address : $href;
        }

        $comparable = fn (string $url) => strtolower(rtrim((string) preg_replace('#^[a-z]+://#i', '', $url), '/'));

        if ($comparable($label) === $comparable($address)) {
            return $isContact ? $label : $href;
        }

        return $label.' ('.($isContact ? $address : $href).')';
    }

    protected static function preformatted(DOMElement $element): string
    {
        $text = str_replace(["\r\n", "\r", "\t"], ["\n", "\n", '    '], $element->textContent);

        return str_replace(' ', self::SPACE, trim($text, "\n"));
    }

    protected static function quote(DOMElement $quote): string
    {
        $lines = explode("\n", self::normalize(self::children($quote)));

        return implode("\n", array_map(fn (string $line) => $line === '' ? '>' : '> '.$line, $lines));
    }

    protected static function list(DOMElement $list): string
    {
        $items = [];
        $number = (int) ($list->getAttribute('start') ?: 1);
        $ordered = strtolower($list->tagName) === 'ol';

        foreach ($list->childNodes as $child) {
            if (! $child instanceof DOMElement || strtolower($child->tagName) !== 'li' || self::isHidden($child)) {
                continue;
            }

            $marker = $ordered ? ($number++).'. ' : '- ';
            $indent = str_repeat(self::SPACE, mb_strlen($marker));
            $lines = explode("\n", self::normalize(self::item($child)));
            $first = array_shift($lines);

            $items[] = implode("\n", [
                $marker.$first,
                ...array_map(fn (string $line) => $line === '' ? '' : $indent.$line, $lines),
            ]);
        }

        return implode("\n", $items);
    }

    protected static function item(DOMElement $item): string
    {
        $text = '';

        foreach ($item->childNodes as $child) {
            $isList = $child instanceof DOMElement
                && in_array(strtolower($child->tagName), ['ul', 'ol'], true)
                && ! self::isHidden($child);

            $text .= $isList ? "\n".self::list($child)."\n" : self::node($child);
        }

        return $text;
    }

    protected static function definitions(DOMElement $list): string
    {
        $rows = [];
        $term = null;

        foreach ($list->childNodes as $child) {
            if (! $child instanceof DOMElement || self::isHidden($child)) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if ($tag === 'dt') {
                if ($term !== null) {
                    $rows[] = [$term, ''];
                }

                $term = rtrim(self::inline($child), ': ');
            } elseif ($tag === 'dd') {
                $rows[] = [$term, self::inline($child)];
                $term = null;
            }
        }

        if ($term !== null) {
            $rows[] = [$term, ''];
        }

        if ($rows === []) {
            return '';
        }

        $width = max(0, ...array_map(
            fn (array $row) => $row[0] === null || $row[0] === '' ? 0 : mb_strwidth($row[0]) + 1,
            $rows
        ));

        return implode("\n", array_map(function (array $row) use ($width) {
            $term = $row[0] === null || $row[0] === '' ? '' : $row[0].':';
            $space = $row[1] === '' ? '' : str_repeat(self::SPACE, $width - mb_strwidth($term) + ($width > 0 ? 1 : 0));

            return $term.$space.$row[1];
        }, $rows));
    }

    protected static function table(DOMElement $table): string
    {
        if (strtolower($table->getAttribute('role')) === 'presentation') {
            return self::children($table);
        }

        $rows = self::rows($table);

        if ($rows === []) {
            return '';
        }

        $widths = [];

        foreach ($rows as $row) {
            foreach ($row['cells'] as $column => $cell) {
                $widths[$column] = max($widths[$column] ?? 0, mb_strwidth($cell['text']));
            }
        }

        $lines = [];

        foreach ($rows as $index => $row) {
            $cells = [];

            foreach ($widths as $column => $width) {
                $cell = $row['cells'][$column] ?? ['text' => '', 'align' => 'left'];
                $cells[] = self::pad($cell['text'], $width, $cell['align']);
            }

            $lines[] = (string) preg_replace('/'.self::SPACE.'+$/u', '', implode(' | ', $cells));

            if ($row['heading'] && ! ($rows[$index + 1]['heading'] ?? true)) {
                $lines[] = implode('-|-', array_map(fn (int $width) => str_repeat('-', $width), $widths));
            }
        }

        return implode("\n", $lines);
    }

    /**
     * @return list<array{heading: bool, cells: list<array{text: string, align: string}>}>
     */
    protected static function rows(DOMElement $element, bool $heading = false): array
    {
        $rows = [];

        foreach ($element->childNodes as $child) {
            if (! $child instanceof DOMElement || self::isHidden($child)) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, ['thead', 'tbody', 'tfoot'], true)) {
                array_push($rows, ...self::rows($child, $tag === 'thead'));

                continue;
            }

            if ($tag !== 'tr') {
                continue;
            }

            $cells = [];
            $headings = true;

            foreach ($child->childNodes as $cell) {
                if (! $cell instanceof DOMElement || ! in_array(strtolower($cell->tagName), ['td', 'th'], true)) {
                    continue;
                }

                $headings = $headings && strtolower($cell->tagName) === 'th';
                $cells[] = ['text' => self::inline($cell), 'align' => self::align($cell)];
            }

            if ($cells !== []) {
                $rows[] = ['heading' => $heading || $headings, 'cells' => $cells];
            }
        }

        return $rows;
    }

    protected static function align(DOMElement $cell): string
    {
        $align = preg_match('/text-align\s*:\s*(left|right|center)/i', $cell->getAttribute('style'), $matches)
            ? $matches[1]
            : $cell->getAttribute('align');

        return in_array($align = strtolower($align), ['right', 'center'], true) ? $align : 'left';
    }

    protected static function pad(string $text, int $width, string $align): string
    {
        $space = max(0, $width - mb_strwidth($text));
        $before = match ($align) {
            'right' => $space,
            'center' => intdiv($space, 2),
            default => 0,
        };

        return str_repeat(self::SPACE, $before).$text.str_repeat(self::SPACE, $space - $before);
    }
}
