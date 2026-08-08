<?php

namespace App\Services\Connectors;

use App\Models\Connection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Facades\Socialite;

/**
 * Adaptador OAuth para Slack (driver "slack" de Socialite, scopes de usuario
 * tipo "identity.*"). Igual que con Discord, este conector solo identifica y
 * vincula la cuenta del usuario; el envio de mensajes en si (accion
 * slack.send_message) se hara con el token de un bot de aplicacion invitado
 * al workspace, ya que un scope de usuario "identity" no autoriza a publicar
 * en canales.
 */
class SlackConnector implements ConnectorInterface, ActionExecutable
{
    public function name(): string
    {
        return 'slack';
    }

    public function scopes(): array
    {
        return Config::get('services.slack.scopes', ['identity.basic', 'identity.email']);
    }

    public function redirect(): RedirectResponse
    {
        return Socialite::driver('slack')
            ->scopes($this->scopes())
            ->redirect();
    }

    public function handleCallback(Request $request): array
    {
        $slackUser = Socialite::driver('slack')->user();

        return [
            'provider_account_id' => (string) $slackUser->getId(),
            'provider_account_name' => $slackUser->getName() ?? $slackUser->getEmail(),
            'access_token' => $slackUser->token,
            'refresh_token' => null,
            'token_type' => 'bearer',
            'expires_at' => null,
            'scopes' => $this->scopes(),
            'meta' => [
                'avatar' => $slackUser->getAvatar(),
                'team_id' => $slackUser->organization_id ?? null,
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
        ];
    }

    /**
     * Usa el bot token de la aplicación (SLACK_BOT_USER_OAUTH_TOKEN, el mismo
     * que usa el canal de notificaciones de Laravel), no el access_token OAuth
     * de $connection: el scope "identity.*" solo identifica al usuario, no
     * autoriza a publicar en canales.
     */
    public function execute(string $type, array $config, array $input, Connection $connection): array
    {
        if ($type !== 'send_message') {
            throw new \InvalidArgumentException("SlackConnector no soporta el tipo de acción [{$type}].");
        }

        $botToken = Config::get('services.slack.notifications.bot_user_oauth_token');

        $response = Http::withToken($botToken)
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
}
