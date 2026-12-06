<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExternalWorkRequest extends Model
{
    protected $fillable = [
        'description', 'asset_type', 'asset_name', 'machine_id', 'company', 'status',
        'requested_by', 'coordinated_by', 'started_by', 'resolved_by', 'resolution', 'duration_minutes',
        'visit_date',
    ];

    protected function casts(): array
    {
        return ['visit_date' => 'date'];
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function machine(): BelongsTo
    {
        return $this->belongsTo(Machine::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(ExternalWorkRequestEvent::class);
    }
}
