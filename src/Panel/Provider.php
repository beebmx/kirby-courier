<?php

declare(strict_types=1);

namespace Beebmx\KirbyCourier\Panel;

use Beebmx\KirbyCourier\Enums\Status;
use Beebmx\KirbyCourier\Enums\Transport;
use Kirby\Http\Environment;
use Kirby\Toolkit\A;
use Kirby\Toolkit\I18n;
use Kirby\Toolkit\Str;
use Kirby\Toolkit\V;

/**
 * The settings of the provider that really sends the emails, as Kirby and kirby-email-plus resolve them.
 * Secrets like passwords and API keys are only reported as configured or missing.
 */
class Provider extends Settings
{
    /**
     * The provider that sends the emails: kirby-email-plus sends with its own providers,
     * everything else goes through the PHPMailer of Kirby, which only knows SMTP and PHP mail()
     */
    public function type(): Transport
    {
        if ($this->hasPlus() && $this->needsPlus()) {
            return $this->requested();
        }

        return Transport::tryFrom((string) $this->transport('type')) === Transport::Smtp
            ? Transport::Smtp
            : Transport::Mail;
    }

    /**
     * @return list<Setting>
     */
    public function settings(): array
    {
        return [
            $this->provider(),
            ...match ($this->type()) {
                Transport::Mail => $this->mail(),
                Transport::Smtp => $this->smtp(),
                Transport::Mailgun => $this->mailgun(),
                Transport::Resend => $this->resend(),
            },
        ];
    }

    /**
     * The domain the provider sends from, when its settings tell it:
     * the Mailgun domain, or the SMTP username when it's an email address
     */
    public function domain(): ?string
    {
        if ($this->isLocal()) {
            return null;
        }

        $username = (string) $this->transport('username');

        $domain = match ($this->type()) {
            Transport::Mailgun => $this->plus('mailgun.domain'),
            Transport::Smtp => V::email($username) ? Str::after($username, '@') : null,
            default => null,
        };

        return empty($domain) ? null : Str::lower($domain);
    }

    /**
     * A local SMTP server, or a site in local development, accepts any sender and doesn't need credentials.
     * Both are detected like Kirby does it: the SMTP host is checked as the host and address of a local request.
     */
    public function isLocal(): bool
    {
        if ($this->type() !== Transport::Smtp) {
            return false;
        }

        $host = (string) $this->transport('host');
        $server = new Environment(['cli' => false], ['SERVER_NAME' => $host, 'REMOTE_ADDR' => $host]);

        return $server->isLocal() || $this->kirby->system()->isLocal();
    }

    protected function provider(): Setting
    {
        $isMissingPlus = $this->needsPlus() && ! $this->hasPlus();

        return new Setting(
            label: $this->t('provider'),
            value: $this->type()->label(),
            status: $isMissingPlus ? Status::Negative : null,
            help: $isMissingPlus ? $this->t('plus.missing', ['provider' => $this->requested()->label()]) : null,
        );
    }

    /**
     * @return list<Setting>
     */
    protected function mail(): array
    {
        $path = (string) ini_get('sendmail_path');

        return $path === '' ? [] : [new Setting($this->t('sendmail'), $path)];
    }

    /**
     * @return list<Setting>
     */
    protected function smtp(): array
    {
        $auth = (bool) $this->transport('auth', false);

        return [
            $this->required($this->t('host'), $this->transport('host')),
            $this->port(),
            $this->security(),
            $this->auth($auth),
            ...$auth ? [
                $this->required($this->t('username'), $this->transport('username'), $this->isLocal()),
                $this->secret(I18n::translate('password'), $this->transport('password'), $this->isLocal()),
            ] : [],
        ];
    }

    /**
     * @return list<Setting>
     */
    protected function mailgun(): array
    {
        return [
            $this->required($this->t('domain'), $this->plus('mailgun.domain')),
            new Setting($this->t('endpoint'), (string) $this->plus('mailgun.endpoint', 'https://api.mailgun.net')),
            $this->secret($this->t('key'), $this->plus('mailgun.key')),
        ];
    }

    /**
     * @return list<Setting>
     */
    protected function resend(): array
    {
        return [
            $this->secret($this->t('key'), $this->plus('resend.key')),
        ];
    }

    /**
     * Remote SMTP servers almost always need authentication, local mail servers don't
     */
    protected function auth(bool $auth): Setting
    {
        return new Setting($this->t('auth'), $auth, match (true) {
            $auth => Status::Positive,
            $this->isLocal() => null,
            default => Status::Negative,
        });
    }

    /**
     * Without a port PHPMailer connects to 25, and an automatic security without a port uses 587
     */
    protected function port(): Setting
    {
        return match (true) {
            $this->transport('port') !== null => new Setting($this->t('port'), (string) $this->transport('port')),
            $this->transport('security') === true => new Setting($this->t('port'), '587', help: $this->t('detected')),
            default => new Setting($this->t('port'), '25', help: $this->t('default')),
        };
    }

    /**
     * Kirby uses SSL when the security is not set, and detects it from the port when it is `true`
     */
    protected function security(): Setting
    {
        $label = $this->t('security');
        $security = $this->transport('security');

        return match (true) {
            $security === null => new Setting($label, 'ssl', help: $this->t('default')),
            $security === true => match ($this->transport('port')) {
                null, 587 => new Setting($label, 'tls', help: $this->t('detected')),
                465 => new Setting($label, 'ssl', help: $this->t('detected')),
                default => new Setting($label, 'true', Status::Negative, $this->t('security.unknown')),
            },
            empty($security) => new Setting($label, $this->t('none')),
            default => new Setting($label, (string) $security),
        };
    }

    protected function required(string $label, mixed $value, bool $local = false): Setting
    {
        return empty($value)
            ? $this->missing($label, $local)
            : new Setting($label, (string) $value);
    }

    protected function secret(string $label, mixed $value, bool $local = false): Setting
    {
        return empty($value)
            ? $this->missing($label, $local)
            : new Setting($label, $this->t('configured'), Status::Positive);
    }

    /**
     * Local mail servers work without the value, so it's not a warning there
     */
    protected function missing(string $label, bool $local = false): Setting
    {
        return $local
            ? new Setting($label, $this->t('missing'), help: $this->t('local'))
            : new Setting($label, $this->t('missing'), Status::Negative, $this->t('required'));
    }

    /**
     * The provider asked for: kirby-email-plus takes it from its own option or the transport type
     */
    protected function requested(): ?Transport
    {
        return Transport::tryFrom((string) ($this->plus('type') ?: $this->transport('type')));
    }

    protected function needsPlus(): bool
    {
        return $this->requested()?->needsPlus() ?? false;
    }

    protected function hasPlus(): bool
    {
        return $this->kirby->plugin('beebmx/email-plus') !== null;
    }

    protected function transport(string $key, mixed $default = null): mixed
    {
        return A::get((array) $this->kirby->option('email.transport', []), $key, $default);
    }

    protected function plus(string $key, mixed $default = null): mixed
    {
        return $this->kirby->option('beebmx.email-plus.'.$key, $default);
    }

    protected function t(string $key, array $replace = []): string
    {
        return I18n::template('beebmx.courier.panel.email.'.$key, replace: $replace);
    }
}
