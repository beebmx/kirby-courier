<?php

declare(strict_types=1);

namespace Beebmx\KirbyCourier;

use Kirby\Auth\Challenge;
use Kirby\Panel\Controller\Drawer\UserEmailChallengeDrawerController;

class CourierChallengeDrawer extends UserEmailChallengeDrawerController
{
    protected function challenge(): Challenge
    {
        $challenges = $this->kirby->auth()->challenges();

        return $challenges->get(
            type: in_array('courier', $challenges->enabled(), true) ? 'courier' : 'email',
            user: $this->user,
            mode: '2fa'
        );
    }
}
