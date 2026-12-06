<?php

namespace App\Support;

use App\Notifications\ManagerRequestForwardedNotification;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mime\Exception\RfcComplianceException;

class ManagerRequestMailer
{
    public function send(ManagerRequestForwardedNotification $notification): bool
    {
        $recipient = config('papirus.manager_email');
        if (! is_string($recipient) || ! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            report(new RuntimeException('Manager notification email address is missing or invalid.'));

            return false;
        }

        if (in_array(config('mail.default'), ['log', 'array'], true)) {
            report(new RuntimeException('Manager notification cannot be delivered by the configured mailer.'));

            return false;
        }

        try {
            Notification::send(Notification::routes(['mail' => $recipient]), $notification);
        } catch (TransportExceptionInterface|RfcComplianceException $exception) {
            report($exception);

            return false;
        }

        return true;
    }
}
