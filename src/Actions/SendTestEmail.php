<?php

declare(strict_types=1);

namespace Beebmx\KirbyCourier\Actions;

use Beebmx\KirbyCourier\CourierChallenge;
use Beebmx\KirbyCourier\Notification\Message;
use Kirby\Cms\App;
use Kirby\Cms\User;
use Kirby\Email\Email;
use Kirby\Exception\PermissionException;
use Kirby\Toolkit\I18n;
use Kirby\Toolkit\Str;
use Kirby\Toolkit\V;
use Throwable;

class SendTestEmail
{
    public const array TYPES = ['sample', 'login', 'password-reset'];

    /**
     * @throws PermissionException If the Courier area is disabled or the user can't access it
     */
    public function __invoke(App $kirby): array
    {
        $this->authorize($kirby);

        $email = $kirby->request()->get('email');

        if (! V::email($email)) {
            return [
                'success' => false,
                'message' => I18n::translate('error.validation.email', 'Please enter a valid email address'),
            ];
        }

        $type = in_array($kirby->request()->get('type'), self::TYPES, true)
            ? $kirby->request()->get('type')
            : 'sample';

        try {
            $success = match ($type) {
                'sample' => $this->sample($kirby, $email),
                default => $this->challenge($kirby, $email, $type),
            };
        } catch (Throwable) {
            $success = false;
        }

        return [
            'success' => $success,
            'message' => $success
                ? I18n::translate('beebmx.courier.panel.email.sent', 'The test email has been sent successfully.')
                : I18n::translate('beebmx.courier.panel.email.sent.failed', 'Something went wrong while sending the test email.'),
        ];
    }

    protected function sample(App $kirby, string $email): bool
    {
        return (new Message)
            ->to($email)
            ->subject(I18n::translate('beebmx.courier.panel.email.subject', 'Test Email'))
            ->preheader(I18n::translate('beebmx.courier.panel.email.preheader', 'A sample of the emails sent with Courier'))
            ->line(I18n::translate('beebmx.courier.panel.email.message', 'This is a test email.'))
            ->details([
                I18n::translate('view.site', 'Site') => (string) $kirby->site()->title()->or('Courier'),
                I18n::translate('user', 'User') => (string) $kirby->user()?->nameOrEmail(),
                I18n::translate('date', 'Date') => date('Y-m-d H:i'),
            ], title: I18n::translate('beebmx.courier.panel.email.details', 'Details'))
            ->action('Panel', $kirby->url('panel'))
            ->divider(label: 'Testing email')
            ->line(I18n::translate('beebmx.courier.panel.email.outro', 'If you can read this email, your email settings are working.'))
            ->salutation(I18n::translate('beebmx.courier.panel.email.salutation', 'Good bye!'))
            ->send()
            ->isSent();
    }

    protected function challenge(App $kirby, string $email, string $mode): bool
    {
        $recipient = new User([
            'email' => $email,
            'name' => (string) $kirby->user()?->name(),
            'language' => $kirby->user()?->language(),
        ]);

        $challenge = new class($recipient, 'courier', $mode, (int) $kirby->auth()->challenges()->timeout()) extends CourierChallenge
        {
            public function preview(string $code): void
            {
                $this->send($code);
            }
        };

        $code = Str::random(6, 'num');
        $challenge->preview(substr($code, 0, 3).' '.substr($code, 3, 3));

        return Email::$debug === false;
    }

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
