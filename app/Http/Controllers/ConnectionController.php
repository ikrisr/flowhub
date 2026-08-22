<?php

namespace App\Http\Controllers;

use App\Models\Connection;
use App\Services\Connectors\ConnectorManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ConnectionController extends Controller
{
    protected array $providerLabels = [
        'github' => 'GitHub',
        'discord' => 'Discord',
        'linkedin' => 'LinkedIn',
        'slack' => 'Slack',
        'gmail' => 'Gmail',
        'google_calendar' => 'Google Calendar',
    ];

    public function index(
        Request $request,
        ConnectorManager $connectors
    ): Response {
        $existing = $request->user()
            ->connections()
            ->whereNull('revoked_at')
            ->get()
            ->keyBy('provider');

        $apps = collect(
            $connectors->availableProviders()
        )->map(
            function (string $provider) use ($existing) {
                $connection = $existing->get($provider);

                return [
                    'provider' => $provider,

                    'label' =>
                    $this->providerLabels[$provider]
                        ?? ucfirst($provider),

                    'connected' =>
                    (bool) $connection,

                    'account_name' =>
                    $connection?->provider_account_name,

                    'connection_id' =>
                    $connection?->id,
                ];
            }
        )->values();

        /*
     * Estado real de Claude Desktop / MCP
     * para el usuario autenticado.
     */
        $mcpConnected = $request->user()
            ->mcpConnections()
            ->where(
                'client',
                'claude_desktop'
            )
            ->where(
                'is_active',
                true
            )
            ->exists();

        return Inertia::render(
            'Connections/Index',
            [
                'apps' => $apps,
                'mcpConnected' => $mcpConnected,
            ]
        );
    }

    public function redirect(string $provider, ConnectorManager $connectors): RedirectResponse
    {
        $this->ensureProviderExists($provider, $connectors);

        return $connectors->make($provider)->redirect();
    }

    public function callback(Request $request, string $provider, ConnectorManager $connectors): RedirectResponse
    {
        $this->ensureProviderExists($provider, $connectors);

        $data = $connectors->make($provider)->handleCallback($request);

        $request->user()->connections()->updateOrCreate(
            [
                'provider' => $provider,
                'provider_account_id' => $data['provider_account_id'],
            ],
            [
                'provider_account_name' => $data['provider_account_name'],
                'access_token' => $data['access_token'],
                'refresh_token' => $data['refresh_token'],
                'token_type' => $data['token_type'],
                'expires_at' => $data['expires_at'],
                'scopes' => $data['scopes'],
                'meta' => $data['meta'],
                'revoked_at' => null,
            ]
        );

        return redirect()
            ->route('connections.index')
            ->with('success', 'Conexión creada correctamente.');
    }

    public function destroy(Request $request, Connection $connection): RedirectResponse
    {
        abort_unless($connection->user_id === $request->user()->id, 403);

        $connection->delete();

        return redirect()
            ->route('connections.index')
            ->with('success', 'Conexión eliminada correctamente.');
    }

    protected function ensureProviderExists(string $provider, ConnectorManager $connectors): void
    {
        if (! in_array($provider, $connectors->availableProviders(), true)) {
            throw new NotFoundHttpException();
        }
    }
}
