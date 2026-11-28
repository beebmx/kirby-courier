<?php

use Kirby\Cms\App;
use Kirby\Email\Email;
use Kirby\Exception\PermissionException;

beforeEach(function () {
    Email::$debug = true;
    Email::$emails = [];
});

describe('area', function () {
    it('is not available for guests', function () {
        $area = (require dirname(__DIR__, 2).'/extensions/areas.php')['courier'](App());

        expect($area)->toBe([]);
    });

    it('can be disabled', function () {
        $kirby = App(options: ['beebmx.courier.panel' => false], users: ['email' => 'john@doe.co', 'role' => 'admin']);
        $kirby->impersonate('john@doe.co');

        expect((require dirname(__DIR__, 2).'/extensions/areas.php')['courier']($kirby))->toBe([]);
    });

    it('renders the courier view', function () {
        $kirby = App(users: ['email' => 'john@doe.co', 'role' => 'admin']);
        $kirby->impersonate('john@doe.co');

        expect(courierView($kirby))
            ->component->toBe('k-courier-view')
            ->title->toBe('Courier')
            ->props->toHaveKeys(['user', 'transport', 'plus', 'courier']);
    });

    it('never exposes the transport credentials', function () {
        $kirby = App(
            options: ['email' => ['transport' => [
                'type' => 'smtp',
                'host' => 'smtp.example.com',
                'port' => 587,
                'security' => 'tls',
                'auth' => true,
                'username' => 'courier',
                'password' => 'secret-password',
            ]]],
            users: ['email' => 'john@doe.co', 'role' => 'admin'],
        );
        $kirby->impersonate('john@doe.co');

        expect(courierView($kirby)['props']['transport'])
            ->toBe([
                'type' => 'smtp',
                'host' => 'smtp.example.com',
                'port' => 587,
                'security' => 'tls',
                'auth' => true,
                'username' => 'courier',
            ])
            ->not->toHaveKey('password');
    });
});

describe('test email', function () {
    it('validates the email address', function () {
        expect(testEmail(['email' => 'invalid']))
            ->success->toBeFalse()
            ->and(Email::$emails)->toHaveCount(0);
    });

    it('sends a test email with a link to the panel', function () {
        $response = testEmail();

        // in debug mode the email is captured but never sent
        expect($response)
            ->success->toBe(Email::$emails[0]->isSent())
            ->message->toBe('Something went wrong while sending the test email.')
            ->and(Email::$emails)->toHaveCount(1)
            ->and(Email::$emails[0])
            ->to()->toEqual(['john@doe.co' => ''])
            ->subject()->toBe('Test Email')
            ->and(Email::$emails[0]->body()->html())
            ->toContain('This is a test email.', 'http://example.com/panel');
    });

    it('sends a sample of the courier emails by default', function () {
        testEmail();

        expect(Email::$emails[0]->body()->html())
            ->toContain('class="preheader"', 'This is a test email.', 'class="details"', 'class="divider"', 'http://example.com/panel')
            ->and(Email::$emails[0]->body()->text())
            ->toContain('Details', 'Site:', 'User:', 'If you can read this email, your email settings are working.');
    });

    it('sends the sample for an unknown type', function () {
        testEmail(['email' => 'john@doe.co', 'type' => 'unknown']);

        expect(Email::$emails[0])->subject()->toBe('Test Email');
    });

    it('sends the login code email of the courier challenge with a sample code', function () {
        $response = testEmail(['email' => 'john@doe.co', 'type' => 'login']);

        expect($response)
            ->success->toBeFalse()
            ->and(Email::$emails)->toHaveCount(1)
            ->and(Email::$emails[0])
            ->to()->toEqual(['john@doe.co' => ''])
            ->subject()->toBe('Your login code')
            ->and(Email::$emails[0]->body()->html())
            ->toContain('code-content', 'login code', '10 minutes')
            ->and(sentCode())
            ->toMatch('/^\d{3} \d{3}$/')
            ->and(App::instance()->session()->get('kirby.challenge.type'))
            ->toBeNull();
    });

    it('sends the password reset code email of the courier challenge with a sample code', function () {
        testEmail(['email' => 'john@doe.co', 'type' => 'password-reset']);

        expect(Email::$emails[0])
            ->subject()->toBe('Your password reset code')
            ->and(Email::$emails[0]->body()->html())
            ->toContain('code-content', 'password reset code');
    });

    it('uses the timeout of the challenges in the code emails', function () {
        testEmail(['email' => 'john@doe.co', 'type' => 'login'], options: ['auth' => ['challenge' => ['timeout' => 300]]]);

        expect(Email::$emails[0]->body()->html())->toContain('5 minutes');
    });

    it('can not be sent by guests', function () {
        testEmail(login: false);
    })->throws(PermissionException::class);

    it('can not be sent when the panel area is disabled', function () {
        testEmail(options: ['beebmx.courier.panel' => false]);
    })->throws(PermissionException::class);

    it('can not be sent by roles without access to the courier area', function () {
        testEmail(role: 'editor', roles: [
            ['name' => 'admin'],
            ['name' => 'editor', 'permissions' => ['access' => ['courier' => false]]],
        ]);
    })->throws(PermissionException::class);

    it('can not be sent by roles without access to the panel', function () {
        testEmail(role: 'client', roles: [
            ['name' => 'admin'],
            ['name' => 'client', 'permissions' => ['access' => ['panel' => false]]],
        ]);
    })->throws(PermissionException::class);

    it('can be sent by roles with access to the courier area', function () {
        testEmail(role: 'editor', roles: [
            ['name' => 'admin'],
            ['name' => 'editor', 'permissions' => ['access' => ['courier' => true]]],
        ]);

        expect(Email::$emails)->toHaveCount(1);
    });

    it('does not send anything when it is not allowed', function () {
        try {
            testEmail(options: ['beebmx.courier.panel' => false]);
        } catch (PermissionException) {
        }

        expect(Email::$emails)->toHaveCount(0);
    });
});
