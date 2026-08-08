<?php

namespace App\Services\Connectors;

use App\Models\Connection;
use App\Models\Trigger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Facades\Socialite;

/**
 * Adaptador OAuth para GitHub (Authorization Code Flow via Laravel Socialite).
 * Los tokens de OAuth Apps clasicas de GitHub no expiran, por lo que no hay
 * refresh_token que renovar (supportsTokenRefresh() = false).
 */
class GitHubConnector implements ConnectorInterface, WebhookVerifiable, ActionExecutable
{
    public function name(): string
    {
        return 'github';
    }

    public function scopes(): array
    {
        return Config::get('services.github.scopes', ['repo']);
    }

    public function redirect(): RedirectResponse
    {
        return Socialite::driver('github')
            ->scopes($this->scopes())
            ->redirect();
    }

    public function handleCallback(Request $request): array
    {
        $githubUser = Socialite::driver('github')->user();

        return [
            'provider_account_id' => (string) $githubUser->getId(),
            'provider_account_name' => $githubUser->getNickname() ?? $githubUser->getName(),
            'access_token' => $githubUser->token,
            'refresh_token' => $githubUser->refreshToken ?? null,
            'token_type' => 'bearer',
            'expires_at' => null,
            'scopes' => $this->scopes(),
            'meta' => [
                'avatar' => $githubUser->getAvatar(),
                'email' => $githubUser->getEmail(),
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

    /**
     * Verifica la firma HMAC-SHA256 que GitHub envia en el header
     * X-Hub-Signature-256 usando el secreto configurado al crear el webhook.
     */
    public function verifyWebhookSignature(Request $request, Trigger $trigger): bool
    {
        $secret = $trigger->config['webhook_secret'] ?? Config::get('services.github.webhook_secret');

        if (! $secret) {
            return false;
        }

        $signature = $request->header('X-Hub-Signature-256', '');
        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);

        return hash_equals($expected, $signature);
    }

    public function actionTypes(): array
    {
        return [
            [
                'type' => 'create_issue',
                'label' => 'Crear issue',
                'description' => 'Crea una incidencia (issue) en un repositorio de GitHub.',
                'fields' => [
                    ['name' => 'repo', 'label' => 'Repositorio (owner/repo)', 'type' => 'text', 'required' => true],
                    ['name' => 'title', 'label' => 'Título', 'type' => 'text', 'required' => true],
                    ['name' => 'body', 'label' => 'Descripción', 'type' => 'textarea', 'required' => false],
                ],
            ],
        ];
    }

    public function execute(string $type, array $config, array $input, Connection $connection): array
    {
        if ($type !== 'create_issue') {
            throw new \InvalidArgumentException("GitHubConnector no soporta el tipo de acción [{$type}].");
        }

        $response = Http::withToken($connection->access_token)
            ->acceptJson()
            ->post("https://api.github.com/repos/{$config['repo']}/issues", [
                'title' => $config['title'],
                'body' => $config['body'] ?? '',
            ])
            ->throw();

        return [
            'success' => true,
            'output' => [
                'issue_number' => $response->json('number'),
                'url' => $response->json('html_url'),
            ],
        ];
    }
}
