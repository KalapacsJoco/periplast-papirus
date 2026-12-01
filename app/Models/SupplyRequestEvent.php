<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplyRequestEvent extends Model
{
    protected $fillable = ['user_id', 'action', 'description', 'item_number', 'quantity', 'note'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
