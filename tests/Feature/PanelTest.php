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
            ->props->toHaveKeys(['user', 'provider', 'courier']);
    });

    it('never exposes the credentials of the provider', function () {
        $kirby = App(
            options: [
                'email' => ['transport' => ['type' => 'smtp', 'auth' => true, 'username' => 'courier', 'password' => 'secret-password']],
                'beebmx.email-plus' => ['mailgun' => ['key' => 'secret-key']],
            ],
            users: ['email' => 'john@doe.co', 'role' => 'admin'],
        );
        $kirby->impersonate('john@doe.co');

        expect(json_encode(courierView($kirby)['props']))
            ->not->toContain('secret-password', 'secret-key');
    });
});

describe('courier', function () {
    it('shows the courier settings', function () {
        $settings = courierSettings(['beebmx.courier.from' => ['address' => 'no-reply@doe.co', 'name' => 'Doe']]);

        expect($settings)->toHaveKeys(['Logo', 'From name', 'From email', 'Courier challenge', 'Login codes from'])
            ->and($settings['Logo'])->toMatchArray(['value' => 'None'])
            ->and($settings['From name'])->toMatchArray(['value' => 'Doe'])
            ->and($settings['From email'])->toMatchArray(['value' => 'no-reply@doe.co', 'status' => null]);
    });

    it('warns when the from email is still the example address', function () {
        expect(courierSettings())
            ->{'From email'}->toBe(['label' => 'From email', 'value' => 'hello@example.com', 'status' => 'negative', 'help' => 'This is an example address, set your own.']);
    });

    it('warns when the from email is not valid', function () {
        expect(courierSettings(['beebmx.courier.from.address' => 'no-reply']))
            ->{'From email'}->toMatchArray(['status' => 'negative', 'help' => 'Not a valid email address.']);
    });

    it('sends the login codes from the courier address', function () {
        expect(courierSettings(['beebmx.courier.from.address' => 'no-reply@doe.co']))
            ->{'Login codes from'}->toMatchArray(['value' => 'no-reply@doe.co', 'status' => null]);
    });

    it('sends the login codes from the address of kirby when it is set', function () {
        expect(courierSettings(['auth' => ['challenge' => ['email' => ['from' => 'codes@doe.co']]]]))
            ->{'Login codes from'}->toMatchArray(['value' => 'codes@doe.co', 'status' => null]);
    });

    it('warns when the senders are not on the domain of the provider', function () {
        $settings = courierSettings([
            'email' => ['transport' => ['type' => 'smtp', 'username' => 'postmaster@doe.co']],
            'beebmx.courier.from.address' => 'no-reply@example.org',
            'auth' => ['challenge' => ['email' => ['from' => 'codes@doe.co']]],
        ]);

        expect($settings['From email'])->toMatchArray([
            'status' => 'negative',
            'help' => 'Not on the domain of the provider (doe.co): the emails may be rejected or marked as spam.',
        ])
            ->and($settings['Login codes from'])->toMatchArray(['status' => null]);
    });

    it('accepts the subdomains of the provider domain', function () {
        expect(courierSettings([
            'email' => ['transport' => ['type' => 'smtp', 'username' => 'postmaster@mg.doe.co']],
            'beebmx.courier.from.address' => 'no-reply@notifications.doe.co',
        ]))
            ->{'From email'}->toMatchArray(['status' => null]);
    });

    it('does not check the domain of a local smtp server', function () {
        expect(courierSettings([
            'email' => ['transport' => ['type' => 'smtp', 'host' => '127.0.0.1', 'username' => 'postmaster@doe.co']],
            'beebmx.courier.from.address' => 'no-reply@example.org',
        ]))
            ->{'From email'}->toMatchArray(['status' => null]);
    });

    it('does not check the domain when the provider does not tell it', function () {
        expect(courierSettings([
            'email' => ['transport' => ['type' => 'smtp', 'username' => 'courier']],
            'beebmx.courier.from.address' => 'no-reply@example.org',
        ]))
            ->{'From email'}->toMatchArray(['status' => null]);
    });

    it('warns when the courier challenge is not enabled', function () {
        expect(courierSettings())
            ->{'Courier challenge'}->toBe([
                'label' => 'Courier challenge',
                'value' => false,
                'status' => 'negative',
                'help' => 'Add "courier" to the auth.challenges option to send the login codes with Courier.',
            ]);
    });

    it('shows how long the codes of the courier challenge are valid', function () {
        expect(courierSettings(['auth' => ['challenges' => ['webauthn', 'totp', 'courier']]]))
            ->{'Courier challenge'}->toMatchArray(['value' => true, 'status' => 'positive', 'help' => 'The codes are valid for 10 minutes.']);
    });

    it('takes the timeout of the codes from kirby', function () {
        expect(courierSettings(['auth' => ['challenges' => ['courier' => true], 'challenge' => ['timeout' => 15 * 60]]]))
            ->{'Courier challenge'}->toMatchArray(['status' => 'positive', 'help' => 'The codes are valid for 15 minutes.']);
    });

    it('warns when the email challenge is enabled next to the courier challenge', function () {
        expect(courierSettings(['auth' => ['challenges' => ['email', 'courier']]]))
            ->{'Courier challenge'}->toMatchArray([
                'value' => true,
                'status' => 'negative',
                'help' => 'Remove "email" from the auth.challenges option: the login view offers the code twice.',
            ]);
    });

    it('ignores the disabled challenges', function () {
        expect(courierSettings(['auth' => ['challenges' => ['email' => false, 'courier' => true]]]))
            ->{'Courier challenge'}->toMatchArray(['status' => 'positive']);
    });
});

describe('provider', function () {
    it('sends with php mail by default', function () {
        $settings = providerSettings();

        expect($settings['Provider'])->toMatchArray(['value' => 'mail()'])
            ->and($settings)->not->toHaveKeys(['Host', 'Port', 'Security', 'Authentication', 'Username']);
    });

    it('shows the smtp settings', function () {
        $settings = providerSettings([
            'type' => 'smtp',
            'host' => 'smtp.example.com',
            'port' => 587,
            'security' => 'tls',
            'auth' => true,
            'username' => 'courier',
            'password' => 'secret-password',
        ]);

        expect($settings)
            ->Provider->value->toBe('SMTP')
            ->Host->value->toBe('smtp.example.com')
            ->Port->value->toBe('587')
            ->Security->value->toBe('tls')
            ->Authentication->toMatchArray(['value' => true, 'status' => 'positive'])
            ->Username->value->toBe('courier')
            ->Password->toBe(['label' => 'Password', 'value' => 'Configured', 'status' => 'positive', 'help' => null]);
    });

    it('shows the security and port that kirby uses by default', function () {
        expect(providerSettings(['type' => 'smtp', 'host' => 'smtp.example.com']))
            ->Security->toMatchArray(['value' => 'ssl', 'help' => 'Default value'])
            ->Port->toMatchArray(['value' => '25', 'help' => 'Default value']);
    });

    it('detects the security from the port', function (?int $port, string $security, string $expected) {
        expect(providerSettings(['type' => 'smtp', 'security' => true, 'port' => $port]))
            ->Security->toMatchArray(['value' => $security, 'status' => null, 'help' => 'Detected automatically'])
            ->Port->value->toBe($expected);
    })->with([
        'no port' => [null, 'tls', '587'],
        'tls port' => [587, 'tls', '587'],
        'ssl port' => [465, 'ssl', '465'],
    ]);

    it('warns when the security can not be detected from the port', function () {
        expect(providerSettings(['type' => 'smtp', 'security' => true, 'port' => 2525]))
            ->Security->toMatchArray(['value' => 'true', 'status' => 'negative']);
    });

    it('shows when the smtp connection has no security', function () {
        expect(providerSettings(['type' => 'smtp', 'security' => false]))
            ->Security->value->toBe('None');
    });

    it('only shows the credentials when the smtp authentication is enabled', function () {
        $settings = providerSettings(['type' => 'smtp', 'auth' => false, 'username' => 'courier']);

        expect($settings['Authentication'])->toMatchArray(['value' => false, 'status' => 'negative'])
            ->and($settings)->not->toHaveKeys(['Username', 'Password']);
    });

    it('warns about the missing smtp settings', function () {
        expect(providerSettings(['type' => 'smtp', 'auth' => true]))
            ->Host->toBe(['label' => 'Host', 'value' => 'Missing', 'status' => 'negative', 'help' => 'Required to send emails.'])
            ->Username->status->toBe('negative')
            ->Password->status->toBe('negative');
    });

    it('does not warn about the credentials of a local smtp server', function (string $host) {
        expect(providerSettings(['type' => 'smtp', 'host' => $host, 'auth' => true]))
            ->Username->toMatchArray(['value' => 'Missing', 'status' => null, 'help' => 'Not required for local development.'])
            ->Password->toMatchArray(['value' => 'Missing', 'status' => null]);
    })->with(['localhost', '127.0.0.1', '::1', 'mail.test', 'mailpit.local', 'mail.ddev.site']);

    it('does not warn when a local smtp server has no authentication', function () {
        expect(providerSettings(['type' => 'smtp', 'host' => '127.0.0.1', 'auth' => false]))
            ->Authentication->toMatchArray(['value' => false, 'status' => null]);
    });

    it('does not warn about the smtp credentials in local development', function () {
        expect(providerSettings(['type' => 'smtp', 'host' => 'smtp.example.com', 'auth' => true], domain: 'courier.test'))
            ->Password->toMatchArray(['status' => null, 'help' => 'Not required for local development.']);
    });

    it('still warns about a missing host of a local smtp server', function () {
        expect(providerSettings(['type' => 'smtp', 'auth' => true], domain: 'courier.test'))
            ->Host->status->toBe('negative');
    });

    it('still warns about the missing keys of email plus in local development', function () {
        $settings = providerSettings(['host' => '127.0.0.1'], ['type' => 'resend'], installed: true, domain: 'courier.test');

        expect($settings['API key'])->toMatchArray(['status' => 'negative']);
    });

    it('shows the resend settings of email plus instead of the transport', function () {
        $settings = providerSettings(['type' => 'smtp', 'host' => 'smtp.example.com'], ['type' => 'resend', 'resend' => ['key' => 'secret-key']], installed: true);

        expect($settings['Provider'])->toMatchArray(['value' => 'Resend'])
            ->and($settings['API key'])->toMatchArray(['value' => 'Configured', 'status' => 'positive'])
            ->and($settings)->not->toHaveKey('Host');
    });

    it('shows the mailgun settings of email plus from the transport type', function () {
        $settings = providerSettings(['type' => 'mailgun'], ['mailgun' => ['domain' => 'mg.example.com']], installed: true);

        expect($settings)
            ->Provider->value->toBe('Mailgun')
            ->Domain->value->toBe('mg.example.com')
            ->Endpoint->value->toBe('https://api.mailgun.net')
            ->and($settings['API key'])
            ->toMatchArray(['value' => 'Missing', 'status' => 'negative']);
    });

    it('warns when email plus is not installed', function () {
        $settings = providerSettings(['type' => 'smtp', 'host' => 'smtp.example.com'], ['type' => 'resend']);

        expect($settings['Provider'])->toMatchArray([
            'value' => 'SMTP',
            'status' => 'negative',
            'help' => 'Install the kirby-email-plus plugin to send with Resend.',
        ])
            ->and($settings)->toHaveKey('Host');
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

    it('shows why the test email could not be sent', function () {
        Email::$debug = false;

        expect(testEmail(options: ['email' => ['transport' => ['type' => 'smtp', 'security' => true, 'port' => 2525]]]))
            ->success->toBeFalse()
            ->message->toBe('Something went wrong while sending the test email. Could not automatically detect the "security" protocol from the "port" option, please set it explicitly to "tls" or "ssl".');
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

describe('preview', function () {
    it('previews the sample email without sending it', function () {
        expect(previewEmail())
            ->toHaveKeys(['logo', 'from', 'subject', 'html', 'text'])
            ->logo->toBeNull()
            ->from->toBe('Example <hello@example.com>')
            ->subject->toBe('Test Email')
            ->html->toContain('This is a test email.', 'class="details"')
            ->text->toContain('If you can read this email, your email settings are working.')
            ->and(Email::$emails)->toHaveCount(0);
    });

    it('previews the code emails with the courier sender', function (string $type, string $subject) {
        expect(previewEmail(['type' => $type]))
            ->from->toBe('Example <hello@example.com>')
            ->subject->toBe($subject)
            ->html->toContain('code-content', 'Jane Doe')
            ->and(Email::$emails)->toHaveCount(0)
            ->and(App::instance()->session()->get('kirby.challenge.type'))->toBeNull();
    })->with([
        'login' => ['login', 'Your login code'],
        'password reset' => ['password-reset', 'Your password reset code'],
    ]);

    it('previews the logo of courier', function () {
        expect(previewEmail(options: ['beebmx.courier.logo' => 'https://doe.co/logo.png']))
            ->logo->toBe('https://doe.co/logo.png');
    });

    it('previews the sample for an unknown type', function () {
        expect(previewEmail(['type' => 'unknown']))
            ->subject->toBe('Test Email');
    });

    it('can not be previewed by guests', function () {
        previewEmail(login: false);
    })->throws(PermissionException::class);

    it('can not be previewed when the panel area is disabled', function () {
        previewEmail(options: ['beebmx.courier.panel' => false]);
    })->throws(PermissionException::class);

    it('can not be previewed by roles without access to the courier area', function () {
        previewEmail(role: 'editor', roles: [
            ['name' => 'admin'],
            ['name' => 'editor', 'permissions' => ['access' => ['courier' => false]]],
        ]);
    })->throws(PermissionException::class);
});
