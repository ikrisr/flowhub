<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Automation extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function trigger(): HasOne
    {
        return $this->hasOne(Trigger::class);
    }

    public function conditions(): HasMany
    {
        return $this->hasMany(Condition::class)
            ->orderBy('position');
    }

    public function actions(): HasMany
    {
        return $this->hasMany(Action::class)
            ->orderBy('position');
    }

    public function executions(): HasMany
    {
        return $this->hasMany(Execution::class);
    }
}
