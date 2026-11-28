<?php

declare(strict_types=1);

namespace Beebmx\KirbyCourier;

use Kirby\Cms\App;
use Kirby\Http\Url as KirbyUrl;

class Url
{
    public static function absolute(string $url): string
    {
        $url = trim($url);

        // Empty, anchors, protocol relative and any URL with a scheme (https:, mailto:, data:, cid:)
        if ($url === '' || str_starts_with($url, '#') || str_starts_with($url, '//') || preg_match('/^[a-z][a-z0-9+.-]*:/i', $url) === 1) {
            return $url;
        }

        if (($base = self::base()) === null) {
            return $url;
        }

        $path = '/'.ltrim($url, '/');

        // A relative URL of the site starts with its subfolder, which is already part of the base
        foreach (array_unique([self::path(App::instance()->url('index') ?? ''), self::path($base)]) as $folder) {
            if ($folder !== '' && ($path === $folder || str_starts_with($path, $folder.'/'))) {
                $path = substr($path, strlen($folder)) ?: '/';

                break;
            }
        }

        return $base.$path;
    }

    public static function base(): ?string
    {
        $kirby = App::instance();

        foreach ([$kirby->option('beebmx.courier.url'), $kirby->url('index')] as $base) {
            if (is_string($base) && KirbyUrl::isAbsolute($base)) {
                return rtrim($base, '/');
            }
        }

        return null;
    }

    protected static function path(string $url): string
    {
        return rtrim((string) parse_url($url, PHP_URL_PATH), '/');
    }
}
