<?php

declare(strict_types=1);

namespace Beebmx\KirbyCourier;

use Kirby\Cms\File;
use Kirby\Cms\FileVersion;
use Kirby\Content\Field;
use Kirby\Filesystem\Asset;

class Image
{
    public const int DENSITY = 2;

    protected function __construct(
        public readonly string $url,
        public readonly ?int $width,
        public readonly string $alt,
        public readonly ?int $maxWidth = null,
    ) {}

    public static function from(mixed $src, mixed $width = null, ?string $alt = null): ?self
    {
        if ($src instanceof Field) {
            $src = $src->toFile();
        }

        $width = is_numeric($width) && (int) $width > 0 ? (int) $width : null;

        return match (true) {
            is_string($src) => self::fromUrl($src, $width, $alt),
            $src instanceof FileVersion => self::fromVersion($src, $width, $alt),
            $src instanceof File, $src instanceof Asset => self::fromFile($src, $width, $alt),
            default => null,
        };
    }

    protected static function fromUrl(string $url, ?int $width, ?string $alt): ?self
    {
        $url = trim($url);

        return $url === '' ? null : new self($url, $width, trim((string) $alt));
    }

    protected static function fromFile(File|Asset $file, ?int $width, ?string $alt): ?self
    {
        if ($file->type() !== 'image' || $file->exists() === false) {
            return null;
        }

        $original = (int) $file->width();
        $size = self::size($width, $original);

        $url = $size !== null && $file->isResizable() && $original > $size * self::DENSITY
            ? $file->resize($size * self::DENSITY)->url()
            : $file->url();

        return new self(Url::absolute((string) $url), $size, self::alt($file, $alt), self::maxWidth($width, $original));
    }

    protected static function fromVersion(FileVersion $version, ?int $width, ?string $alt): ?self
    {
        $original = $version->original();

        if (! $original instanceof File && ! $original instanceof Asset) {
            return null;
        }

        if ($original->exists() === false) {
            return null;
        }

        $modified = (int) ($version->modifications()['width'] ?? 0);
        $available = $modified > 0 ? $modified : (int) $original->width();

        return new self(
            Url::absolute((string) $version->url()),
            self::size($width, $available),
            self::alt($original, $alt),
            self::maxWidth($width, $available),
        );
    }

    protected static function size(?int $width, int $original): ?int
    {
        return $width !== null && $original > 0 ? min($width, $original) : $width;
    }

    protected static function maxWidth(?int $width, int $original): ?int
    {
        return $width === null && $original > 0 ? $original : null;
    }

    public function style(): string
    {
        return match (true) {
            $this->width !== null => 'max-width: 100%;',
            $this->maxWidth !== null => "width: 100%; max-width: {$this->maxWidth}px;",
            default => 'width: 100%;',
        };
    }

    protected static function alt(File|Asset $file, ?string $alt): string
    {
        if ($alt === null && $file instanceof File) {
            $alt = $file->content()->get('alt')->value();
        }

        return trim((string) $alt);
    }
}
