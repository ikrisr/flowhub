<?php

namespace App\Services\Connectors;

use App\Models\Connection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Facades\Socialite;

/**
 * Adaptador OAuth para Discord (Authorization Code Flow via SocialiteProviders\Discord).
 *
 * Nota de diseno: el scope delegado usado aqui es "identify", suficiente para
 * que el usuario autorice y quede vinculada su cuenta de Discord (requisito
 * de conexion de terceros via OAuth). El envio de mensajes en si (accion
 * discord.send_message) lo realiza un bot de la aplicacion, dado que la API
 * de Discord no permite publicar en canales usando un access_token de OAuth
 * de usuario comun; el patron estandar (y el que usan plataformas como
 * Zapier/Make) es un bot de aplicacion que el usuario invita a su servidor
 * y sobre el que indica el channel_id destino al configurar la accion.
 */
class DiscordConnector implements ConnectorInterface, ActionExecutable
{
    public function name(): string
    {
        return 'discord';
    }

    public function scopes(): array
    {
        return Config::get('services.discord.scopes', ['identify']);
    }

    public function redirect(): RedirectResponse
    {
        return Socialite::driver('discord')
            ->scopes($this->scopes())
            ->redirect();
    }

    public function handleCallback(Request $request): array
    {
        $discordUser = Socialite::driver('discord')->user();

        return [
            'provider_account_id' => (string) $discordUser->getId(),
            'provider_account_name' => $discordUser->getNickname() ?? $discordUser->getName(),
            'access_token' => $discordUser->token,
            'refresh_token' => $discordUser->refreshToken,
            'token_type' => 'bearer',
            'expires_at' => $discordUser->expiresIn ? Carbon::now()->addSeconds($discordUser->expiresIn) : null,
            'scopes' => $this->scopes(),
            'meta' => [
                'avatar' => $discordUser->getAvatar(),
            ],
        ];
    }

    public function refreshToken(Connection $connection): Connection
    {
        if (! $connection->refresh_token) {
            return $connection;
        }

        $response = Http::asForm()->post('https://discord.com/api/oauth2/token', [
            'grant_type' => 'refresh_token',
            'refresh_token' => $connection->refresh_token,
            'client_id' => Config::get('services.discord.client_id'),
            'client_secret' => Config::get('services.discord.client_secret'),
        ])->throw()->json();

        $connection->update([
            'access_token' => $response['access_token'],
            'refresh_token' => $response['refresh_token'] ?? $connection->refresh_token,
            'expires_at' => Carbon::now()->addSeconds($response['expires_in'] ?? 604800),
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
                'type' => 'send_message',
                'label' => 'Enviar mensaje',
                'description' => 'Publica un mensaje en un canal de Discord, vía el bot de la aplicación.',
                'fields' => [
                    ['name' => 'channel_id', 'label' => 'ID del canal', 'type' => 'text', 'required' => true],
                    ['name' => 'message', 'label' => 'Mensaje', 'type' => 'textarea', 'required' => true],
                ],
            ],
        ];
    }

    /**
     * Usa el bot token de la aplicación (services.discord.bot_token), no el
     * access_token OAuth de $connection: ver nota de diseño en la cabecera.
     */
    public function execute(string $type, array $config, array $input, Connection $connection): array
    {
        if ($type !== 'send_message') {
            throw new \InvalidArgumentException("DiscordConnector no soporta el tipo de acción [{$type}].");
        }

        $botToken = Config::get('services.discord.bot_token');

        $response = Http::withHeaders(['Authorization' => "Bot {$botToken}"])
            ->acceptJson()
            ->post("https://discord.com/api/v10/channels/{$config['channel_id']}/messages", [
                'content' => $config['message'],
            ])
            ->throw();

        return [
            'success' => true,
            'output' => ['message_id' => $response->json('id')],
        ];
    }
}
