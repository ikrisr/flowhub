<?php

namespace App\Services\Connectors;

use App\Models\Connection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Facades\Socialite;

/**
 * Adaptador OAuth para Slack, con instalación de bot por workspace (driver
 * "slack" de Socialite en modo ->asBotUser()). Cada usuario que conecta Slack
 * autoriza un bot de FlowHub directamente en su propio workspace, con los
 * scopes de bot (chat:write, channels:manage, etc.) incluidos en el mismo
 * consentimiento OAuth — así el token que queda guardado en Connection ya
 * puede ejecutar acciones (enviar mensajes, crear canales) sin que nadie
 * tenga que tocar la configuración de la app a mano.
 */
class SlackConnector implements ConnectorInterface, ActionExecutable
{
    public function name(): string
    {
        return 'slack';
    }

    public function scopes(): array
    {
        return Config::get('services.slack.scopes', ['chat:write', 'channels:manage']);
    }

    public function redirect(): RedirectResponse
    {
        return Socialite::driver('slack')
            ->asBotUser()
            ->scopes($this->scopes())
            ->redirect();
    }

    /**
     * No usamos Socialite::driver('slack')->user() acá: en modo bot
     * (->asBotUser()), Socialite intenta identificar al usuario llamando a
     * users.identity con el token devuelto, pero ese token es el del bot y
     * no tiene scope de identidad, así que esa llamada siempre falla.
     * En su lugar hacemos el intercambio de código nosotros mismos —
     * Slack ya nos da todo lo que necesitamos (token del bot, workspace,
     * usuario que autorizó) en la misma respuesta de oauth.v2.access —
     * y replicamos a mano la verificación de "state" que hace Socialite.
     */
    public function handleCallback(Request $request): array
    {
        if (! $this->hasValidOAuthState($request)) {
            throw new \RuntimeException('Estado inválido en el callback de OAuth de Slack.');
        }

        $response = Http::asForm()
            ->post('https://slack.com/api/oauth.v2.access', [
                'client_id' => Config::get('services.slack.client_id'),
                'client_secret' => Config::get('services.slack.client_secret'),
                'code' => $request->input('code'),
                'redirect_uri' => Config::get('services.slack.redirect'),
            ])
            ->throw();

        if (! $response->json('ok')) {
            throw new \RuntimeException('Slack OAuth error: '.$response->json('error', 'desconocido'));
        }

        return [
            'provider_account_id' => (string) $response->json('team.id'),
            'provider_account_name' => $response->json('team.name'),
            'access_token' => $response->json('access_token'),
            'refresh_token' => null,
            'token_type' => 'bot',
            'expires_at' => null,
            'scopes' => explode(',', $response->json('scope', '')),
            'meta' => [
                'bot_user_id' => $response->json('bot_user_id'),
                'authed_user_id' => $response->json('authed_user.id'),
            ],
        ];
    }

    private function hasValidOAuthState(Request $request): bool
    {
        $state = $request->session()->pull('state');

        return ! empty($state) && hash_equals($state, (string) $request->input('state'));
    }

    public function refreshToken(Connection $connection): Connection
    {
        return $connection;
    }

    public function supportsTokenRefresh(): bool
    {
        return false;
    }

    public function actionTypes(): array
    {
        return [
            [
                'type' => 'send_message',
                'label' => 'Enviar mensaje',
                'description' => 'Publica un mensaje en un canal de Slack, vía el bot de la aplicación.',
                'fields' => [
                    ['name' => 'channel', 'label' => 'Canal (ej. #general o ID)', 'type' => 'text', 'required' => true],
                    ['name' => 'message', 'label' => 'Mensaje', 'type' => 'textarea', 'required' => true],
                ],
            ],
            [
                'type' => 'create_channel',
                'label' => 'Crear canal',
                'description' => 'Crea un canal público nuevo en el workspace de Slack, vía el bot de la aplicación.',
                'fields' => [
                    ['name' => 'name', 'label' => 'Nombre del canal', 'type' => 'text', 'required' => true],
                ],
            ],
        ];
    }

    /**
     * Usa el access_token guardado en $connection: el bot que se instaló al
     * conectar ese workspace (ver handleCallback) ya trae los scopes
     * chat:write y channels:write, así que no depende de ningún valor fijo
     * en .env.
     */
    public function execute(string $type, array $config, array $input, Connection $connection): array
    {
        return match ($type) {
            'send_message' => $this->sendMessage($config, $connection),
            'create_channel' => $this->createChannel($config, $connection),
            default => throw new \InvalidArgumentException("SlackConnector no soporta el tipo de acción [{$type}]."),
        };
    }

    private function sendMessage(array $config, Connection $connection): array
    {
        $response = Http::withToken($connection->access_token)
            ->post('https://slack.com/api/chat.postMessage', [
                'channel' => $config['channel'],
                'text' => $config['message'],
            ])
            ->throw();

        if (! $response->json('ok')) {
            throw new \RuntimeException('Slack API error: '.$response->json('error', 'desconocido'));
        }

        return [
            'success' => true,
            'output' => ['ts' => $response->json('ts')],
        ];
    }

    private function createChannel(array $config, Connection $connection): array
    {
        $response = Http::withToken($connection->access_token)
            ->post('https://slack.com/api/conversations.create', [
                'name' => $config['name'],
            ])
            ->throw();

        if (! $response->json('ok')) {
            throw new \RuntimeException('Slack API error: '.$response->json('error', 'desconocido'));
        }

        return [
            'success' => true,
            'output' => [
                'channel_id' => $response->json('channel.id'),
                'channel_name' => $response->json('channel.name'),
            ],
        ];
    }
}
