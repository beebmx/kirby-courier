<?php

declare(strict_types=1);

namespace Beebmx\KirbyCourier\Panel;

use Beebmx\KirbyCourier\CourierChallenge;
use Beebmx\KirbyCourier\Notification\Message;
use Kirby\Cms\App;
use Kirby\Cms\User;
use Kirby\Toolkit\I18n;
use Kirby\Toolkit\Str;

/**
 * The test emails of the Courier area: a sample of the Courier design,
 * or the login and password reset emails of the courier challenge with a sample code
 */
class TestEmail
{
    public const array TYPES = ['sample', 'login', 'password-reset'];

    public function __construct(
        protected App $kirby,
        protected string $email,
        protected mixed $type = 'sample',
    ) {}

    public function message(): Message
    {
        return match ($this->type()) {
            'sample' => $this->sample(),
            default => $this->challenge(),
        };
    }

    /**
     * The email as it would be received, without sending it
     */
    public function preview(): array
    {
        $message = $this->message();
        $email = $message->build();

        return [
            'logo' => $message->logo,
            'from' => $email['fromName'] ? "{$email['fromName']} <{$email['from']}>" : $email['from'],
            'subject' => $email['subject'],
            'html' => $message->render()->toHtml(),
            'text' => $message->renderText()->toHtml(),
        ];
    }

    /**
     * Unknown types get the sample
     */
    protected function type(): string
    {
        return in_array($this->type, self::TYPES, true) ? $this->type : 'sample';
    }

    protected function sample(): Message
    {
        return (new Message)
            ->to($this->email)
            ->subject(I18n::translate('beebmx.courier.panel.email.subject', 'Test Email'))
            ->preheader(I18n::translate('beebmx.courier.panel.email.preheader', 'A sample of the emails sent with Courier'))
            ->line(I18n::translate('beebmx.courier.panel.email.message', 'This is a test email.'))
            ->details([
                I18n::translate('view.site', 'Site') => (string) $this->kirby->site()->title()->or('Courier'),
                I18n::translate('user', 'User') => (string) $this->kirby->user()?->nameOrEmail(),
                I18n::translate('date', 'Date') => date('Y-m-d H:i'),
            ], title: I18n::translate('beebmx.courier.panel.email.details', 'Details'))
            ->action('Panel', $this->kirby->url('panel'))
            ->divider(label: 'Testing email')
            ->line(I18n::translate('beebmx.courier.panel.email.outro', 'If you can read this email, your email settings are working.'))
            ->salutation(I18n::translate('beebmx.courier.panel.email.salutation', 'Good bye!'));
    }

    /**
     * The email of the challenge for the recipient, without creating a code for the session
     */
    protected function challenge(): Message
    {
        $challenge = new class($this->recipient(), 'courier', $this->type(), (int) $this->kirby->auth()->challenges()->timeout()) extends CourierChallenge
        {
            public function message(string $code): Message
            {
                return parent::message($code);
            }
        };

        return $challenge->message($this->code());
    }

    /**
     * The recipient with the name and language of the current user
     */
    protected function recipient(): User
    {
        return new User([
            'email' => $this->email,
            'name' => (string) $this->kirby->user()?->name(),
            'language' => $this->kirby->user()?->language(),
        ]);
    }

    protected function code(): string
    {
        return implode(' ', str_split(Str::random(6, 'num'), 3));
    }
}
