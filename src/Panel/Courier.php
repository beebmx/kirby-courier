<?php

declare(strict_types=1);

namespace Beebmx\KirbyCourier\Panel;

use Beebmx\KirbyCourier\Enums\Status;
use Beebmx\KirbyCourier\Logo;
use Kirby\Toolkit\I18n;
use Kirby\Toolkit\Str;
use Kirby\Toolkit\V;

/**
 * The settings of Courier, with warnings for the senders that would fail or end up as spam
 */
class Courier extends Settings
{
    /**
     * The from address of the Courier options
     */
    public const string EXAMPLE = 'hello@example.com';

    public function settings(): array
    {
        return [
            new Setting($this->t('logo'), Logo::url($this->kirby->option('beebmx.courier.logo')) ?? $this->t('none')),
            new Setting($this->t('from.name'), (string) $this->kirby->option('beebmx.courier.from.name') ?: $this->t('none')),
            $this->sender($this->t('from.email'), $this->from()),
            $this->challenges(),
            $this->sender($this->t('challenge'), $this->challengeFrom()),
        ];
    }

    protected function sender(string $label, string $address): Setting
    {
        $domain = (new Provider($this->kirby))->domain();

        return match (true) {
            ! V::email($address) => new Setting($label, $address ?: $this->t('none'), Status::Negative, $this->t('invalid')),
            $address === self::EXAMPLE => new Setting($label, $address, Status::Negative, $this->t('example')),
            $domain !== null && ! $this->isAligned($address, $domain) => new Setting($label, $address, Status::Negative, $this->t('domain', ['domain' => $domain])),
            default => new Setting($label, $address),
        };
    }

    /**
     * Kirby only sends the codes with Courier when the `courier` challenge is enabled,
     * and next to the `email` challenge the login view offers the code twice
     */
    protected function challenges(): Setting
    {
        $label = $this->t('challenges');
        $challenges = $this->kirby->auth()->challenges();
        $enabled = array_keys($challenges->config());

        return match (true) {
            ! in_array('courier', $enabled, true) => new Setting($label, false, Status::Negative, $this->t('challenges.disabled')),
            in_array('email', $enabled, true) => new Setting($label, true, Status::Negative, $this->t('challenges.duplicate')),
            default => new Setting($label, true, Status::Positive, $this->timeout($challenges->timeout())),
        };
    }

    /**
     * The codes are valid for the `auth.challenge.timeout` of Kirby, in minutes like the emails tell it
     */
    protected function timeout(?int $seconds): ?string
    {
        return $seconds ? $this->t('challenges.timeout', ['timeout' => round($seconds / 60)]) : null;
    }

    protected function from(): string
    {
        return (string) $this->kirby->option('beebmx.courier.from.address', self::EXAMPLE);
    }

    /**
     * The login and password reset codes can have their own sender with the option of Kirby
     */
    protected function challengeFrom(): string
    {
        return (string) $this->kirby->option('auth.challenge.email.from', $this->from());
    }

    /**
     * The address shares the root domain of the provider, like no-reply@example.com and mg.example.com.
     * Without the public suffix list, domains like example.co.uk always pass: it never warns by mistake.
     */
    protected function isAligned(string $address, string $domain): bool
    {
        return $this->root(Str::after($address, '@')) === $this->root($domain);
    }

    protected function root(string $domain): string
    {
        return implode('.', array_slice(explode('.', Str::lower($domain)), -2));
    }

    protected function t(string $key, array $replace = []): string
    {
        return I18n::template('beebmx.courier.panel.courier.'.$key, replace: $replace);
    }
}
