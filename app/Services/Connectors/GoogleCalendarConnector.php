<?php

namespace App\Services\Connectors;

use App\Models\Connection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;

/**
 * Adaptador OAuth para Google Calendar. Igual que GmailConnector, comparte
 * credenciales de cliente con "google" pero es un conector de automatizacion
 * aparte (scopes de Calendar, redirect_uri propio via buildProvider()).
 */
class GoogleCalendarConnector implements ConnectorInterface, ActionExecutable
{
    public function name(): string
    {
        return 'google_calendar';
    }

    public function scopes(): array
    {
        return Config::get('services.google_calendar.scopes', [
            'openid',
            'email',
            'https://www.googleapis.com/auth/calendar.events',
        ]);
    }

    protected function provider(): GoogleProvider
    {
        return Socialite::buildProvider(GoogleProvider::class, [
            'client_id' => Config::get('services.google.client_id'),
            'client_secret' => Config::get('services.google.client_secret'),
            'redirect' => route('connections.callback', 'google_calendar'),
        ]);
    }

    public function redirect(): RedirectResponse
    {
        return $this->provider()
            ->scopes($this->scopes())
            ->with(['access_type' => 'offline', 'prompt' => 'consent'])
            ->redirect();
    }

    public function handleCallback(Request $request): array
    {
        $googleUser = $this->provider()->user();

        return [
            'provider_account_id' => (string) $googleUser->getId(),
            'provider_account_name' => $googleUser->getEmail() ?? $googleUser->getName(),
            'access_token' => $googleUser->token,
            'refresh_token' => $googleUser->refreshToken ?? null,
            'token_type' => 'bearer',
            'expires_at' => $googleUser->expiresIn ? Carbon::now()->addSeconds($googleUser->expiresIn) : null,
            'scopes' => $this->scopes(),
            'meta' => [
                'avatar' => $googleUser->getAvatar(),
            ],
        ];
    }

    public function refreshToken(Connection $connection): Connection
    {
        if (! $connection->refresh_token) {
            return $connection;
        }

        $token = $this->provider()->refreshToken($connection->refresh_token);

        $connection->update([
            'access_token' => $token->token,
            'refresh_token' => $token->refreshToken ?? $connection->refresh_token,
            'expires_at' => $token->expiresIn ? Carbon::now()->addSeconds($token->expiresIn) : null,
        ]);

        return $connection->fresh();
    }

    public function supportsTokenRefresh(): bool
    {
        return true;
    }

    public function actionTypes(): array
    {
        return [
            [
                'type' => 'create_event',
                'label' => 'Crear evento',
                'description' => 'Crea un evento en el calendario principal del usuario.',
                'fields' => [
                    ['name' => 'summary', 'label' => 'Título del evento', 'type' => 'text', 'required' => true],
                    ['name' => 'description', 'label' => 'Descripción', 'type' => 'textarea', 'required' => false],
                    ['name' => 'start', 'label' => 'Inicio (ISO 8601)', 'type' => 'datetime', 'required' => true],
                    ['name' => 'end', 'label' => 'Fin (ISO 8601)', 'type' => 'datetime', 'required' => true],
                ],
            ],
        ];
    }

    public function execute(string $type, array $config, array $input, Connection $connection): array
    {
        if ($type !== 'create_event') {
            throw new \InvalidArgumentException("GoogleCalendarConnector no soporta el tipo de acción [{$type}].");
        }

        if ($connection->isExpired()) {
            $connection = $this->refreshToken($connection);
        }

        $response = Http::withToken($connection->access_token)
            ->post('https://www.googleapis.com/calendar/v3/calendars/primary/events', [
                'summary' => $config['summary'],
                'description' => $config['description'] ?? '',
                'start' => ['dateTime' => $this->toRfc3339($config['start'])],
                'end' => ['dateTime' => $this->toRfc3339($config['end'])],
            ])
            ->throw();

        return [
            'success' => true,
            'output' => [
                'event_id' => $response->json('id'),
                'url' => $response->json('htmlLink'),
            ],
        ];
    }

    /**
     * El input <datetime-local> del formulario llega sin segundos ni zona
     * horaria (ej. "2026-08-24T08:30"). La API de Calendar exige RFC 3339
     * completo con offset, o rechaza el evento con 400 Bad Request.
     */
    protected function toRfc3339(string $dateTime): string
    {
        return Carbon::parse($dateTime, Config::get('app.timezone'))
            ->toRfc3339String();
    }
}
