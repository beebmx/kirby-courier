<?php

declare(strict_types=1);

namespace Beebmx\KirbyCourier\Actions;

use Beebmx\KirbyCourier\Panel\TestEmail;
use Kirby\Cms\App;
use Kirby\Toolkit\I18n;
use Kirby\Toolkit\V;
use Throwable;

class SendTestEmail extends PanelAction
{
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

        try {
            $success = (new TestEmail($kirby, $email, $kirby->request()->get('type')))
                ->message()
                ->send()
                ->isSent();
        } catch (Throwable $exception) {
            return $this->failed($exception->getMessage());
        }

        return $success ? [
            'success' => true,
            'message' => I18n::translate('beebmx.courier.panel.email.sent', 'The test email has been sent successfully.'),
        ] : $this->failed();
    }

    /**
     * The reason of the failure, like the SMTP error, helps to fix the settings:
     * only users with access to the Courier area get here
     */
    protected function failed(string $reason = ''): array
    {
        $message = I18n::translate('beebmx.courier.panel.email.sent.failed', 'Something went wrong while sending the test email.');

        return [
            'success' => false,
            'message' => trim($message.' '.$reason),
        ];
    }
}
