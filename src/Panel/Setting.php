<?php

declare(strict_types=1);

namespace Beebmx\KirbyCourier\Panel;

use Beebmx\KirbyCourier\Enums\Status;

readonly class Setting
{
    public function __construct(
        public string $label,
        public string|bool $value,
        public ?Status $status = null,
        public ?string $help = null,
    ) {}

    public function toArray(): array
    {
        return [
            'label' => $this->label,
            'value' => $this->value,
            'status' => $this->status?->value,
            'help' => $this->help,
        ];
    }
}
