<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Trigger extends Model
{
    protected $fillable = [
        'automation_id',
        'type',
        'provider',
        'config',
        'webhook_token',
        'last_fired_at',
    ];

    protected function casts(): array
    {
        return [
            'config' => 'array',
            'last_fired_at' => 'datetime',
        ];
    }

    public function automation(): BelongsTo
    {
        return $this->belongsTo(Automation::class);
    }
}
