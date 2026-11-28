<?php

declare(strict_types=1);

namespace Beebmx\KirbyCourier\Notification;

readonly class Element
{
    public function __construct(
        public string $type,
        public array $data = [],
        public string $slot = '',
    ) {}
}
