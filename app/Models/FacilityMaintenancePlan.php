<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FacilityMaintenancePlan extends Model
{
    protected $fillable = ['title', 'description', 'frequency', 'first_due_date', 'next_due_date', 'assignee_ids', 'next_assignee_index', 'active', 'created_by'];

    protected function casts(): array
    {
        return [
            'first_due_date' => 'date',
            'next_due_date' => 'date',
            'assignee_ids' => 'array',
            'active' => 'boolean',
        ];
    }

    public function occurrences(): HasMany
    {
        return $this->hasMany(FacilityMaintenanceOccurrence::class, 'plan_id');
    }
}
