<?php

declare(strict_types=1);

namespace Beebmx\KirbyCourier\Enums;

/**
 * The providers that send the emails, as the `email.transport.type` option of Kirby names them
 */
enum Transport: string
{
    case Mail = 'mail';
    case Smtp = 'smtp';
    case Mailgun = 'mailgun';
    case Resend = 'resend';

    public function label(): string
    {
        return match ($this) {
            self::Mail => 'mail()',
            self::Smtp => 'SMTP',
            self::Mailgun => 'Mailgun',
            self::Resend => 'Resend',
        };
    }

    /**
     * The providers that need the kirby-email-plus plugin
     */
    public function needsPlus(): bool
    {
        return in_array($this, [self::Mailgun, self::Resend], true);
    }
}
