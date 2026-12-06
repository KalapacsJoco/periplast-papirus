<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ManagerRequestForwardedNotification extends Notification
{
    public function __construct(
        private readonly string $requestType,
        private readonly int $requestId,
        private readonly string $requester,
        private readonly string $forwardedBy,
        private readonly string $equipment,
        private readonly string $reason,
        private readonly ?string $details = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $translate = fn (string $key, array $replace = []): string => trans('dashboard.'.$key, $replace, 'hu');
        $replace = [
            'type' => $this->requestType,
            'id' => $this->requestId,
            'requester' => $this->requester,
            'coordinator' => $this->forwardedBy,
            'equipment' => $this->equipment,
            'reason' => $this->reason,
        ];

        $message = (new MailMessage)
            ->subject($translate('manager_forwarded_email_subject', $replace))
            ->greeting($translate('manager_forwarded_email_greeting'))
            ->line($translate('manager_forwarded_email_intro', $replace))
            ->line($translate('manager_forwarded_email_requester', $replace))
            ->line($translate('manager_forwarded_email_coordinator', $replace))
            ->line($translate('manager_forwarded_email_equipment', $replace))
            ->line($translate('manager_forwarded_email_reason', $replace));

        if (filled($this->details)) {
            $message->line($translate('manager_forwarded_email_details', ['details' => $this->details]));
        }

        return $message->action($translate('manager_forwarded_email_action'), url('/'));
    }
}
