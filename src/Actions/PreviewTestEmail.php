<?php

declare(strict_types=1);

namespace Beebmx\KirbyCourier\Actions;

use Beebmx\KirbyCourier\Panel\TestEmail;
use Kirby\Cms\App;

class PreviewTestEmail extends PanelAction
{
    public function __invoke(App $kirby): array
    {
        $this->authorize($kirby);

        return (new TestEmail($kirby, $kirby->user()->email(), $kirby->request()->get('type')))->preview();
    }
}
