<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MachineIssue extends Model
{
    protected $fillable = [
        'machine_id', 'order_id', 'reported_by', 'description', 'stops_production', 'status', 'previous_status', 'previous_problem_description',
        'requested_by', 'repair_description', 'priority', 'assigned_role',
    ];

    protected function casts(): array
    {
        return ['stops_production' => 'boolean'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(MachineRepairAttempt::class);
    }
}
