<?php

namespace App\Services\Connectors;

use App\Models\Connection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Laravel\Socialite\Facades\Socialite;

/**
 * Adaptador OAuth para LinkedIn via Sign In with LinkedIn using OpenID Connect
 * (driver "linkedin-openid" de Socialite). Los tokens de este flujo son de
 * corta duracion (~60 dias) y LinkedIn no entrega refresh_token salvo que la
 * app tenga aprobado el producto "Sign In with LinkedIn v2" con acceso
 * offline, algo que no se puede asumir por defecto.
 */
class LinkedInConnector implements ConnectorInterface
{
    public function name(): string
    {
        return 'linkedin';
    }

    public function scopes(): array
    {
        return Config::get('services.linkedin-openid.scopes', ['openid', 'profile', 'email']);
    }

    public function redirect(): RedirectResponse
    {
        return Socialite::driver('linkedin-openid')
            ->scopes($this->scopes())
            ->redirect();
    }

    public function handleCallback(Request $request): array
    {
        $linkedInUser = Socialite::driver('linkedin-openid')->user();

        return [
            'provider_account_id' => (string) $linkedInUser->getId(),
            'provider_account_name' => $linkedInUser->getName() ?? $linkedInUser->getEmail(),
            'access_token' => $linkedInUser->token,
            'refresh_token' => $linkedInUser->refreshToken ?? null,
            'token_type' => 'bearer',
            'expires_at' => null,
            'scopes' => $this->scopes(),
            'meta' => [
                'avatar' => $linkedInUser->getAvatar(),
                'email' => $linkedInUser->getEmail(),
            ],
        ];
    }

    public function refreshToken(Connection $connection): Connection
    {
        return $connection;
    }

    public function supportsTokenRefresh(): bool
    {
        return false;
    }
}
