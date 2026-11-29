<?php

use Beebmx\KirbyBlade\Application;
use Beebmx\KirbyBlade\Template;
use Beebmx\KirbyCourier\Actions\PreviewTestEmail;
use Beebmx\KirbyCourier\Actions\SendTestEmail;
use Beebmx\KirbyCourier\Blade;
use Beebmx\KirbyCourier\CourierChallenge;
use Beebmx\KirbyCourier\CourierChallengeDrawer;
use Beebmx\KirbyCourier\Panel\Courier;
use Beebmx\KirbyCourier\Panel\Provider;
use Kirby\Cms\App as Kirby;
use Kirby\Cms\User;
use Kirby\Email\Email;
use Kirby\Filesystem\Dir;
use Kirby\Filesystem\F;
use Kirby\Plugin\Plugin;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)->in('Feature', 'Unit');

/*
|--------------------------------------------------------------------------
| Plugins
|--------------------------------------------------------------------------
|
| `beebmx/kirby-blade` is installed in the fixtures plugins folder. Its
| entry point tries to include an optional `vendor/autoload.php`, which
| doesn't exist when it's installed with Composer. Registering it once
| here keeps that warning out of the tests that create the first App.
|
*/

@include_once fixtures('site/plugins/kirby-blade/index.php');

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function App(array $roots = [], array $options = [], string $domain = 'example.com', array $users = [], ?bool $blade = false, array $request = [], array $roles = []): Kirby
{
    Kirby::$enableWhoops = false;

    $kirby = new Kirby([
        'roots' => array_merge([
            'index' => '/dev/null',
            'base' => $base = dirname(__DIR__),
            'tests' => $tests = $base.'/tests',
            'fixtures' => $fixtures = $tests.'/Fixtures',
            'media' => $fixtures.'/media',
            'site' => $site = $fixtures.'/site',
            'content' => $site.'/content',
            'storage' => $fixtures.'/storage',
        ], $roots),
        'server' => [
            'SERVER_NAME' => $domain,
        ],
        'options' => array_merge(
            ['beebmx.courier' => require dirname(__DIR__).'/extensions/options.php'],
            $blade === null ? [] : ['beebmx.kirby-blade.bootstrap' => $blade],
            $options,
        ),
        'request' => $request,
        'roles' => $roles === [] ? null : $roles,
        'users' => $users === [] ? [] : [$users],
        'areas' => require dirname(__DIR__).'/extensions/areas.php',
        'authChallenges' => require dirname(__DIR__).'/extensions/authChallenges.php',
        'commands' => require dirname(__DIR__).'/extensions/commands.php',
        'hooks' => require dirname(__DIR__).'/extensions/hooks.php',
        'templates' => require dirname(__DIR__).'/extensions/templates.php',
        'translations' => require dirname(__DIR__).'/extensions/translations.php',
    ]);

    flushBlade();

    return $kirby;
}

/**
 * kirby-blade keeps one Blade engine per container for the whole process,
 * so every App starts with a fresh one that uses its own roots and options
 */
function flushBlade(): void
{
    if (Blade::isAvailable()) {
        Application::setInstance(null);
        Template::flush();
    }
}

function fixtures(string $path): string
{
    return dirname(__DIR__).'/tests/Fixtures/'.$path;
}

function attachment(string $file): string
{
    return fixtures('attachments/'.$file);
}

function storage(string $path): string
{
    return fixtures('storage/'.$path);
}

function directoriesFor(string $path): array
{
    return Dir::dirs(Kirby::instance()->roots()->templates().'/'.$path, [], true);
}

function filesFor(string $path): array
{
    return Dir::files(Kirby::instance()->roots()->templates().'/'.$path, ['.gitignore'], true);
}

function deleteFor(string $path): void
{
    foreach (filesFor($path) as $file) {
        F::remove($file);
    }

    foreach (directoriesFor($path) as $dir) {
        Dir::remove($dir);
    }
}

/**
 * Returns the text that is copied when the code characters are selected:
 * any whitespace between the characters would be copied too
 */
function copiedCode(string $html): string
{
    preg_match('/class="code-content"[^>]*>(.*?)<\/td>/s', $html, $matches);

    return trim(html_entity_decode(strip_tags($matches[1] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
}

/*
 * Panel
 */

/**
 * Returns the props of the Courier view of the Panel area
 */
function courierView(Kirby $kirby): array
{
    $area = (require dirname(__DIR__).'/extensions/areas.php')['courier']($kirby);

    return $area['views'][0]['action']();
}

/**
 * Returns the email settings of the Courier area by label, with kirby-email-plus installed or not:
 * the plugins of Kirby are static, so it's always removed again
 */
function providerSettings(array $transport = [], array $plus = [], bool $installed = false, string $domain = 'example.com'): array
{
    $kirby = App(options: ['email' => ['transport' => $transport], 'beebmx.email-plus' => $plus], domain: $domain);
    $plugins = $kirby->plugins();

    if ($installed) {
        $kirby->plugins([...$plugins, 'beebmx/email-plus' => new Plugin('beebmx/email-plus', root: fixtures('site'))]);
    }

    try {
        return array_column((new Provider($kirby))->toArray(), null, 'label');
    } finally {
        $kirby->plugins($plugins);
    }
}

/**
 * Returns the Courier settings of the Courier area by label
 */
function courierSettings(array $options = []): array
{
    return array_column((new Courier(App(options: $options)))->toArray(), null, 'label');
}

/**
 * Sends the test email of the Panel area as an admin (or the given role)
 */
function testEmail(array $email = ['email' => 'john@doe.co'], array $options = [], string $role = 'admin', array $roles = [], bool $login = true): array
{
    return (new SendTestEmail)(panelApp($email, $options, $role, $roles, $login));
}

/**
 * Previews the test email of the Panel area as an admin (or the given role)
 */
function previewEmail(array $request = ['type' => 'sample'], array $options = [], string $role = 'admin', array $roles = [], bool $login = true): array
{
    return (new PreviewTestEmail)(panelApp($request, $options, $role, $roles, $login));
}

/**
 * Returns an App for the API actions of the Panel area, with Jane logged in (or not)
 */
function panelApp(array $request, array $options, string $role, array $roles, bool $login): Kirby
{
    $kirby = App(
        options: $options,
        users: ['email' => 'jane@doe.co', 'name' => 'Jane Doe', 'role' => $role],
        request: ['query' => $request],
        roles: $roles,
    );

    if ($login) {
        $kirby->impersonate('jane@doe.co');
    }

    return $kirby;
}

/*
 * Challenge
 */

function challenge(User $user, string $mode = 'login', int $timeout = 438): CourierChallenge
{
    return new CourierChallenge($user, 'courier', $mode, $timeout);
}

/**
 * Sends the email of the challenge without creating its code: `create()` also hashes the code
 * with bcrypt (cost 12 since PHP 8.4, about 0.25s), and these tests only check the email.
 */
function sendChallenge(CourierChallenge $challenge, string $code = '123 456'): void
{
    (fn () => $this->send($code))->call($challenge);
}

/**
 * Returns the code of the first email sent
 */
function sentCode(): string
{
    preg_match('/\d{3} \d{3}/', Email::$emails[0]->body()->text(), $matches);

    return $matches[0];
}

/**
 * Returns an App for the security settings with the given challenges, as a logged in admin
 */
function securityApp(array $challenges, array $request = []): Kirby
{
    // every App starts a new session: Kirby keeps the session cookie in `$_COOKIE`,
    // and the session file of the previous App would still be locked
    unset($_COOKIE['kirby_session']);

    $kirby = App(
        options: ['auth' => ['challenges' => $challenges]],
        // a fixed id, the authorization is stored in the session by user id
        users: ['id' => 'john', 'email' => 'john@doe.co', 'role' => 'admin'],
        request: $request,
    );

    $kirby->impersonate('john@doe.co');

    return $kirby;
}

function securityDrawer(Kirby $kirby): CourierChallengeDrawer
{
    return new CourierChallengeDrawer($kirby->user('john@doe.co'));
}
