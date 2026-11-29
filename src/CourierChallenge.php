<?php

declare(strict_types=1);

namespace Beebmx\KirbyCourier;

use Beebmx\KirbyCourier\Notification\Message;
use Kirby\Auth\Challenge\EmailChallenge;
use Kirby\Toolkit\I18n;

class CourierChallenge extends EmailChallenge
{
    public function label(): string
    {
        return static::i18n('login.challenge.email.label');
    }

    /**
     * Shares the email drawer of the user security settings
     * (see `CourierChallengeDrawer`). When the `email` challenge is
     * enabled too, it already adds the button to the same drawer.
     */
    public function settings(): array
    {
        if (in_array('email', $this->kirby->auth()->challenges()->enabled(), true)) {
            return [];
        }

        return parent::settings();
    }

    /**
     * The `auth.challenge.email.from` option of Kirby, or the from address of Courier
     */
    protected function senderFrom(): string
    {
        return $this->kirby->option(
            'auth.challenge.email.from',
            $this->kirby->option('beebmx.courier.from.address', 'hello@example.com')
        );
    }

    /**
     * The `auth.challenge.email.fromName` option of Kirby, or the from name of Courier
     */
    protected function senderFromName(): string
    {
        return $this->kirby->option(
            'auth.challenge.email.fromName',
            $this->kirby->option('beebmx.courier.from.name', 'Example')
        );
    }

    /**
     * Sends the email with the code to the user
     */
    protected function send(string $code): void
    {
        $this->message($code)->send();
    }

    /**
     * The email with the code for the user
     */
    protected function message(string $code): Message
    {
        // use the login templates for 2FA
        $mode = match ($this->mode) {
            '2fa' => 'login',
            default => $this->mode
        };

        $language = $this->user->language();
        $name = $this->user->nameOrEmail()->value();

        $greeting = $this->kirby->option(
            'beebmx.courier.challenge.greeting',
            I18n::template('beebmx.courier.challenge.email.greeting', null, [
                'name' => $name,
            ], $language)
        );

        $before = $this->kirby->option(
            'beebmx.courier.challenge.email.'.$mode.'.before',
            I18n::template('beebmx.courier.challenge.email.'.$mode.'.before', null, [
                'name' => $name,
                'site' => $this->kirby->system()->title(),
                'timeout' => round($this->timeout / 60),
            ], $language)
        );

        $after = $this->kirby->option(
            'beebmx.courier.challenge.email.'.$mode.'.after',
            I18n::template('beebmx.courier.challenge.email.'.$mode.'.after', null, [
                'name' => $name,
            ], $language)
        );

        return (new Message)
            ->theme($this->kirby->option('beebmx.courier.challenge.theme', 'default'))
            ->from($this->senderFrom(), $this->senderFromName())
            ->to($this->user->email())
            ->subject($this->subject($mode))
            ->greeting($greeting)
            ->line($before)
            ->code($code)
            ->line($after)
            ->salutation((string) $this->kirby->site()->title());
    }
}
