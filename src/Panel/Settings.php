<?php

declare(strict_types=1);

namespace Beebmx\KirbyCourier\Panel;

use Kirby\Cms\App;

/**
 * The rows of a settings table of the Courier area
 */
abstract class Settings
{
    public function __construct(protected App $kirby) {}

    /**
     * @return list<Setting>
     */
    abstract public function settings(): array;

    public function toArray(): array
    {
        return array_map(fn (Setting $setting) => $setting->toArray(), $this->settings());
    }
}
