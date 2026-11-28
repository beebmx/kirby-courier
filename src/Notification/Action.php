<?php

declare(strict_types=1);

namespace Beebmx\KirbyCourier\Notification;

readonly class Action
{
    public function __construct(
        public string $text,
        public string $url,
    ) {}
}
