<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Cuenta de un proveedor externo autorizada por el usuario via OAuth
 * (Authorization Code Flow). access_token/refresh_token viajan cifrados
 * en reposo (cast "encrypted") y nunca se exponen en arrays/JSON.
 */
#[Fillable(['provider', 'provider_account_id', 'provider_account_name', 'access_token', 'refresh_token', 'token_type', 'expires_at', 'scopes', 'meta'])]
#[Hidden(['access_token', 'refresh_token'])]
class Connection extends Model
{
    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'refresh_token' => 'encrypted',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
            'scopes' => 'array',
            'meta' => 'array',
        ];
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
