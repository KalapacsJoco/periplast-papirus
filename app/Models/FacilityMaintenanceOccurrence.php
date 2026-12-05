<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FacilityMaintenanceOccurrence extends Model
{
    protected $fillable = ['plan_id', 'title', 'description', 'due_date', 'assignee_id', 'assignee_name', 'status', 'started_at', 'completed_at', 'completion_note'];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'started_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }
}
