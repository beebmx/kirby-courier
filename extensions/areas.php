<?php

use Beebmx\KirbyCourier\CourierChallengeDrawer;
use Beebmx\KirbyCourier\Panel\Courier;
use Beebmx\KirbyCourier\Panel\Provider;
use Kirby\Cms\App;

return [
    'account' => fn (): array => [
        'drawers' => [
            'account.security.challenge.email' => ['action' => CourierChallengeDrawer::class],
        ],
    ],

    'users' => fn (): array => [
        'drawers' => [
            'user.security.challenge.email' => ['action' => CourierChallengeDrawer::class],
        ],
    ],

    'courier' => function (App $kirby): array {
        if (! $kirby->user() || $kirby->option('beebmx.courier.panel') === false) {
            return [];
        }

        return [
            'label' => $kirby->option('beebmx.courier.panel.label', 'Courier'),
            'icon' => $kirby->option('beebmx.courier.panel.icon', 'email'),
            'menu' => true,
            'link' => 'courier',
            'views' => [[
                'pattern' => 'courier',
                'action' => fn () => [
                    'component' => 'k-courier-view',
                    'title' => $kirby->option('beebmx.courier.panel.label', 'Courier'),
                    'props' => [
                        'user' => $kirby->user()->toArray(),
                        'courier' => (new Courier($kirby))->toArray(),
                        'provider' => (new Provider($kirby))->toArray(),
                    ],
                ],
            ]],
        ];
    },
];
