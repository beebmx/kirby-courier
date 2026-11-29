<?php

declare(strict_types=1);

namespace Beebmx\KirbyCourier\Enums;

enum Status: string
{
    case Positive = 'positive';
    case Negative = 'negative';
}
