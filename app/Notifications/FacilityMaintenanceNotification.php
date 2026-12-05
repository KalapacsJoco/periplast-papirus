<?php

namespace App\Notifications;

use App\Models\FacilityMaintenanceOccurrence;
use Illuminate\Notifications\Notification;

class FacilityMaintenanceNotification extends Notification
{
    public function __construct(private readonly FacilityMaintenanceOccurrence $occurrence) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'event' => 'facility_maintenance_assigned',
            'maintenance_title' => $this->occurrence->title,
            'due_date' => $this->occurrence->due_date->format('Y-m-d'),
        ];
    }
}
