<?php

declare(strict_types=1);

namespace Beebmx\KirbyCourier;

use Closure;
use Kirby\Cms\File;
use Kirby\Content\Field;
use Kirby\Filesystem\Asset;

class Logo
{
    public static function url(mixed $logo): ?string
    {
        if ($logo instanceof Closure) {
            $logo = $logo();
        }

        $url = match (true) {
            is_string($logo) => $logo,
            $logo instanceof Asset, $logo instanceof File => Url::absolute((string) $logo->url()),
            $logo instanceof Field => ($file = $logo->toFile()) ? Url::absolute((string) $file->url()) : null,
            default => null,
        };

        return is_string($url) && trim($url) !== '' ? $url : null;
    }
}
