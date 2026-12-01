<?php

namespace App\Notifications;

use App\Models\Machine;
use Illuminate\Notifications\Notification;

class MachineRepairNotification extends Notification
{
    public function __construct(
        private readonly Machine $machine,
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
            'machine_id' => $this->machine->id,
            'machine' => $this->machine->name,
            'event' => $this->event,
            'actor' => $this->actor,
        ];
    }
}
