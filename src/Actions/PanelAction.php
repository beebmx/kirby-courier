<?php

declare(strict_types=1);

namespace Beebmx\KirbyCourier\Actions;

use Kirby\Cms\App;
use Kirby\Exception\PermissionException;

/**
 * An API action of the Courier area
 */
abstract class PanelAction
{
    /**
     * @throws PermissionException If the Courier area is disabled or the user can't access it
     */
    abstract public function __invoke(App $kirby): array;

    /**
     * @throws PermissionException
     */
    protected function authorize(App $kirby): void
    {
        if ($kirby->option('beebmx.courier.panel') === false) {
            throw new PermissionException(key: 'access.view');
        }

        $kirby->panel()->access()->area('courier', throws: true);
    }
}
