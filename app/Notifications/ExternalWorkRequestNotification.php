<?php

namespace App\Notifications;

use App\Models\ExternalWorkRequest;
use Illuminate\Notifications\Notification;

class ExternalWorkRequestNotification extends Notification
{
    public function __construct(
        private readonly ExternalWorkRequest $request,
        private readonly string $event,
        private readonly string $actor,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'external_work_request_id' => $this->request->id,
            'event' => $this->event,
            'actor' => $this->actor,
        ];
    }
}
