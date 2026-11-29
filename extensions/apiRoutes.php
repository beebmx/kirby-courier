<?php

use Beebmx\KirbyCourier\Actions\PreviewTestEmail;
use Beebmx\KirbyCourier\Actions\SendTestEmail;
use Kirby\Cms\App;

return fn (App $kirby) => [
    [
        'pattern' => 'courier/email/test',
        'method' => 'POST',
        'action' => fn () => (new SendTestEmail)($kirby),
    ], [
        'pattern' => 'courier/email/preview',
        'method' => 'POST',
        'action' => fn () => (new PreviewTestEmail)($kirby),
    ],
];
