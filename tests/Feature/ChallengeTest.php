<?php

use Beebmx\KirbyCourier\CourierChallenge;
use Beebmx\KirbyCourier\CourierChallengeDrawer;
use Kirby\Auth\Challenge\EmailChallenge;
use Kirby\Auth\Pending;
use Kirby\Cms\App;
use Kirby\Email\Email;
use Kirby\Filesystem\Dir;

beforeEach(function () {
    Email::$debug = true;
    Email::$emails = [];

    App(users: [
        'email' => 'john@doe.co',
    ]);

    $this->kirby = App::instance();
    $this->user = $this->kirby->user('john@doe.co');
});

it('extends the core email challenge', function () {
    expect(challenge($this->user))
        ->toBeInstanceOf(EmailChallenge::class)
        ->type()->toBe('courier')
        ->label()->toBe((new EmailChallenge($this->user, 'email', 'login', 438))->label());
});

it('is registered as an auth challenge', function () {
    expect($this->kirby->extensions('authChallenges'))
        ->toHaveKey('courier', CourierChallenge::class);
});

it('challenge is available', function () {
    expect(challenge($this->user, 'login')->isAvailable())
        ->toBeTrue()
        ->and(challenge($this->user, 'password-reset')->isAvailable())
        ->toBeTrue();
});

it('verify challenge', function () {
    $challenge = challenge($this->user);

    expect($challenge->verify('123 456', new Pending))
        ->toBeFalse()
        ->and($challenge->verify('123 456', new Pending(secret: 'test')))
        ->toBeFalse();

    // the cost is stored in the hash, a low cost verifies the same way without the slow default one
    $pending = new Pending(secret: password_hash('123456', PASSWORD_BCRYPT, ['cost' => 4]));

    expect($challenge->verify('123456', $pending))
        ->toBeTrue()
        ->and($challenge->verify('12 34 56', $pending))
        ->toBeTrue()
        ->and($challenge->verify(123456, $pending))
        ->toBeTrue()
        ->and($challenge->verify('654321', $pending))
        ->toBeFalse();
});

it('creates a login code', function () {
    $pending = challenge($this->user, 'login')->create();
    $code = sentCode();

    expect($pending)
        ->toBeInstanceOf(Pending::class)
        ->and(challenge($this->user)->verify($code, $pending))
        ->toBeTrue()
        ->and(Email::$emails)
        ->toHaveCount(1)
        ->and(Email::$emails[0])
        ->from()->toEqual('hello@example.com')
        ->fromName()->toEqual('Example')
        ->to()->toEqual(['john@doe.co' => ''])
        ->subject()->toEqual('Your login code')
        ->and(Email::$emails[0]->body()->html())
        ->toContain('code-content')
        ->toContain('login code')
        ->toContain('john@doe.co')
        ->toContain('7 minutes')
        ->and(copiedCode(Email::$emails[0]->body()->html()))
        ->toBe(str_replace(' ', '', $code));

    Email::$emails = [];
    challenge($this->user, 'login')->create();

    expect(sentCode())
        ->not->toEqual($code);
});

it('sends the codes from the courier sender', function () {
    $kirby = App(options: ['beebmx.courier.from' => ['address' => 'no-reply@doe.co', 'name' => 'Doe']], users: ['email' => 'john@doe.co']);

    sendChallenge(challenge($kirby->user('john@doe.co')));

    expect(Email::$emails[0])
        ->from()->toEqual('no-reply@doe.co')
        ->fromName()->toEqual('Doe');
});

it('sends the codes from the sender of kirby when it is set', function () {
    $kirby = App(
        options: [
            'beebmx.courier.from' => ['address' => 'no-reply@doe.co', 'name' => 'Doe'],
            'auth' => ['challenge' => ['email' => ['from' => 'codes@doe.co', 'fromName' => 'Doe codes']]],
        ],
        users: ['email' => 'john@doe.co'],
    );

    sendChallenge(challenge($kirby->user('john@doe.co')));

    expect(Email::$emails[0])
        ->from()->toEqual('codes@doe.co')
        ->fromName()->toEqual('Doe codes');
});

it('creates a pasword-reset code', function () {
    $pending = challenge($this->user, 'password-reset')->create();
    $code = sentCode();

    expect(challenge($this->user)->verify($code, $pending))
        ->toBeTrue()
        ->and(Email::$emails)
        ->toHaveCount(1)
        ->and(Email::$emails[0])
        ->from()->toEqual('hello@example.com')
        ->fromName()->toEqual('Example')
        ->to()->toEqual(['john@doe.co' => ''])
        ->subject()->toEqual('Your password reset code')
        ->and(Email::$emails[0]->body()->html())
        ->toContain('code-content')
        ->toContain('password reset code')
        ->toContain('john@doe.co')
        ->toContain('7 minutes')
        ->and(copiedCode(Email::$emails[0]->body()->html()))
        ->toBe(str_replace(' ', '', $code));
});

it('uses the login messages for two factor authentication', function () {
    sendChallenge(challenge($this->user, '2fa'));

    expect(Email::$emails[0])
        ->subject()->toEqual('Your login code')
        ->and(Email::$emails[0]->body()->html())
        ->toContain('login code');
});

it('can customize the messages per mode', function () {
    App(
        options: [
            'beebmx.courier.challenge.email.password-reset.before' => 'Custom before reset',
            'beebmx.courier.challenge.email.password-reset.after' => 'Custom after reset',
        ],
        users: ['email' => 'john@doe.co'],
    );

    sendChallenge(challenge(App::instance()->user('john@doe.co'), 'password-reset'));

    expect(Email::$emails[0]->body()->html())
        ->toContain('Custom before reset', 'Custom after reset');
});

describe('security settings', function () {
    // the auth rate limits are stored in the accounts folder
    beforeEach(fn () => Dir::remove(fixtures('site/accounts')));
    afterEach(function () {
        Dir::remove(fixtures('site/accounts'));
        unset($_COOKIE['kirby_session']);
    });

    it('works next to the totp and webauthn challenges', function () {
        $kirby = securityApp(['webauthn', 'totp', 'courier']);
        $user = $kirby->user('john@doe.co');

        expect($kirby->auth()->challenges()->enabled())
            ->toBe(['webauthn', 'totp', 'courier'])
            ->and($kirby->auth()->challenges()->available($user, 'login'))
            ->toBe(['courier'])
            ->and($kirby->auth()->challenges()->firstAvailable($user, 'login'))
            ->toBeInstanceOf(CourierChallenge::class);
    });

    it('adds the email button to the security settings', function () {
        $settings = challenge(securityApp(['webauthn', 'totp', 'courier'])->user('john@doe.co'), '2fa')->settings();

        expect($settings)
            ->toHaveCount(1)
            ->and($settings[0]->render()['props'])
            ->drawer->toEndWith('/security/challenge/email');
    });

    it('leaves the email button to the email challenge when both are enabled', function () {
        expect(challenge(securityApp(['courier', 'email'])->user('john@doe.co'), '2fa')->settings())
            ->toBe([]);
    });

    it('replaces the email challenge drawers', function () {
        $areas = securityApp(['courier'])->load()->areas();

        expect($areas['account']['drawers']['account.security.challenge.email'])
            ->action->toBe(CourierChallengeDrawer::class)
            ->pattern->toBe('(account)/security/challenge/email')
            ->and($areas['users']['drawers']['user.security.challenge.email'])
            ->action->toBe(CourierChallengeDrawer::class)
            ->pattern->toBe('users/(:any)/security/challenge/email');
    });

    it('sends the email two factor authentication code with courier', function () {
        securityDrawer(securityApp(['webauthn', 'totp', 'courier'], ['body' => ['action' => 'code']]))->submit();

        expect(Email::$emails)
            ->toHaveCount(1)
            ->and(Email::$emails[0])
            ->to()->toEqual(['john@doe.co' => ''])
            ->subject()->toEqual('Your login code')
            ->and(Email::$emails[0]->body()->html())
            ->toContain('code-content')
            ->toContain('login code');
    });

    it('sends the email two factor authentication code with courier when the email challenge is enabled too', function () {
        securityDrawer(securityApp(['courier', 'email'], ['body' => ['action' => 'code']]))->submit();

        expect(Email::$emails[0]->body()->html())
            ->toContain('code-content');
    });

    it('enables the email two factor authentication with the courier code', function () {
        $kirby = securityApp(['courier'], ['body' => ['action' => 'code']]);
        $key = 'kirby.security.authorize.john';

        securityDrawer($kirby)->submit();
        $pending = $kirby->session()->get($key);

        // a new request with the code from the Courier email
        $kirby = securityApp(['courier'], ['body' => ['action' => 'create', 'authorization' => sentCode()]]);
        $kirby->session()->set($key, $pending);

        expect($kirby->user('john@doe.co')->secret('email'))
            ->toBeNull()
            ->and(securityDrawer($kirby)->submit())
            ->toBeTrue()
            ->and($kirby->user('john@doe.co')->secret('email'))
            ->toBeTrue();
    });

    it('keeps the core email challenge when courier is not enabled', function () {
        securityDrawer(securityApp(['webauthn', 'totp', 'email'], ['body' => ['action' => 'code']]))->submit();

        expect(Email::$emails)
            ->toHaveCount(1)
            ->and(Email::$emails[0]->body()->html())
            ->not->toContain('code-content');
    });
});
