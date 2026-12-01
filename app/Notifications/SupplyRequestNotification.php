<?php

namespace App\Notifications;

use App\Models\SupplyRequest;
use Illuminate\Notifications\Notification;

class SupplyRequestNotification extends Notification
{
    public function __construct(
        private readonly SupplyRequest $request,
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
            'supply_request_id' => $this->request->id,
            'event' => $this->event,
            'actor' => $this->actor,
        ];
    }
}
