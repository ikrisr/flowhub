<?php

namespace App\Services\Connectors;

use App\Models\Connection;
use App\Models\Trigger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Facades\Socialite;

/** Adaptador para GitHub */
class GitHubConnector implements
    ConnectorInterface,
    WebhookVerifiable,
    WebhookTriggerable,
    ActionExecutable
{
    /**
     * Nombre interno del proveedor.
     */
    public function name(): string
    {
        return 'github';
    }

    /**
     * Permisos solicitados a GitHub.
     */
    public function scopes(): array
    {
        return Config::get(
            'services.github.scopes',
            ['repo']
        );
    }

    /**
     * Redirige al usuario hacia GitHub para iniciar OAuth.
     */
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('github')
            ->scopes($this->scopes())
            ->redirect();
    }

    /**
     * Procesa el callback de OAuth.
     */
    public function handleCallback(Request $request): array
    {
        $githubUser = Socialite::driver('github')->user();

        return [
            'provider_account_id' =>
                (string) $githubUser->getId(),

            'provider_account_name' =>
                $githubUser->getNickname()
                ?? $githubUser->getName(),

            'access_token' =>
                $githubUser->token,

            'refresh_token' =>
                $githubUser->refreshToken ?? null,

            'token_type' =>
                'bearer',

            'expires_at' =>
                null,

            'scopes' =>
                $this->scopes(),

            'meta' => [
                'avatar' =>
                    $githubUser->getAvatar(),

                'email' =>
                    $githubUser->getEmail(),
            ],
        ];
    }

    /**
     * GitHub no necesita renovación de token
     * en esta implementación.
     */
    public function refreshToken(
        Connection $connection
    ): Connection {
        return $connection;
    }

    public function supportsTokenRefresh(): bool
    {
        return false;
    }

    /**
     * Eventos de GitHub disponibles como disparadores.
     */
    public function webhookTriggerEvents(): array
    {
        return [
            [
                'type' => 'issue_opened',

                'label' =>
                    'Se abre un issue',

                'description' =>
                    'La automatización inicia cuando se abre un nuevo issue en GitHub.',
            ],
        ];
    }

    /**
     * Comprueba si el webhook recibido corresponde
     * con el evento seleccionado por el usuario.
     */
    public function matchesWebhookEvent(
        Request $request,
        Trigger $trigger
    ): bool {
        $configuredEvent =
            $trigger->config['event'] ?? null;

        return match ($configuredEvent) {
            'issue_opened' =>
                $request->header('X-GitHub-Event') === 'issues'
                && $request->input('action') === 'opened',

            default => false,
        };
    }

    /**
     * Verifica la firma HMAC-SHA256 enviada por GitHub.
     */
    public function verifyWebhookSignature(
        Request $request,
        Trigger $trigger
    ): bool {
        $secret =
            $trigger->config['webhook_secret']
            ?? Config::get(
                'services.github.webhook_secret'
            );

        if (! $secret) {
            return false;
        }

        $signature =
            $request->header(
                'X-Hub-Signature-256',
                ''
            );

        $expected =
            'sha256=' . hash_hmac(
                'sha256',
                $request->getContent(),
                $secret
            );

        return hash_equals(
            $expected,
            $signature
        );
    }

    /**
     * Acciones que GitHub puede ejecutar desde FlowHub.
     */
    public function actionTypes(): array
    {
        return [
            [
                'type' =>
                    'create_issue',

                'label' =>
                    'Crear issue',

                'description' =>
                    'Crea una incidencia (issue) en un repositorio de GitHub.',

                'fields' => [
                    [
                        'name' => 'repo',
                        'label' => 'Repositorio (owner/repo)',
                        'type' => 'text',
                        'required' => true,
                        'insertable_fields' => ['repository.full_name'],
                    ],

                    [
                        'name' => 'title',
                        'label' => 'Título',
                        'type' => 'text',
                        'required' => true,
                    ],

                    [
                        'name' => 'body',
                        'label' => 'Descripción',
                        'type' => 'textarea',
                        'required' => false,
                    ],
                ],
            ],

            [
                'type' =>
                    'assign_issue',

                'label' =>
                    'Asignar issue',

                'description' =>
                    'Asigna uno o varios usuarios a un issue existente de GitHub.',

                'fields' => [
                    [
                        'name' => 'repo',
                        'label' => 'Repositorio (owner/repo)',
                        'type' => 'text',
                        'required' => true,
                        'insertable_fields' => ['repository.full_name'],
                        'auto_fill' => true,
                    ],

                    [
                        'name' => 'issue_number',
                        'label' => 'Número de issue',
                        'type' => 'text',
                        'required' => true,
                        'insertable_fields' => ['issue.number'],
                        'auto_fill' => true,
                    ],

                    [
                        'name' => 'assignees',
                        'label' => 'Usuarios a asignar (usuarios de GitHub, separados por coma)',
                        'type' => 'text',
                        'required' => true,
                        'insertable_fields' => [],
                    ],
                ],
            ],
        ];
    }

    /**
     * Ejecuta una acción de GitHub.
     */
    public function execute(
        string $type,
        array $config,
        array $input,
        Connection $connection
    ): array {
        return match ($type) {
            'create_issue' => $this->createIssue($config, $connection),
            'assign_issue' => $this->assignIssue($config, $connection),

            default => throw new \InvalidArgumentException(
                "GitHubConnector no soporta el tipo de acción [{$type}]."
            ),
        };
    }

    protected function createIssue(array $config, Connection $connection): array
    {
        $url = sprintf(
            'https://api.github.com/repos/%s/issues',
            $config['repo']
        );

        $response = Http::withToken(
            $connection->access_token
        )
            ->acceptJson()
            ->post($url, [
                'title' =>
                    $config['title'],

                'body' =>
                    $config['body'] ?? '',
            ])
            ->throw();

        return [
            'success' => true,

            'output' => [
                'issue_number' =>
                    $response->json('number'),

                'url' =>
                    $response->json('html_url'),
            ],
        ];
    }

    /**
     * "assignees" llega como texto separado por comas (usuarios de
     * GitHub); GitHub ignora silenciosamente los que no tengan acceso
     * al repo en vez de rechazar el pedido completo.
     */
    protected function assignIssue(array $config, Connection $connection): array
    {
        $url = sprintf(
            'https://api.github.com/repos/%s/issues/%s/assignees',
            $config['repo'],
            $config['issue_number']
        );

        $assignees = collect(explode(',', $config['assignees']))
            ->map(fn ($login) => trim($login))
            ->filter()
            ->values()
            ->all();

        $response = Http::withToken(
            $connection->access_token
        )
            ->acceptJson()
            ->post($url, [
                'assignees' => $assignees,
            ])
            ->throw();

        return [
            'success' => true,

            'output' => [
                'assignees' => collect($response->json('assignees', []))
                    ->pluck('login')
                    ->all(),

                'url' =>
                    $response->json('html_url'),
            ],
        ];
    }
}
