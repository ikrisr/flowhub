
<?php

namespace App\Services\Connectors;

use App\Models\Connection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Interfaz comun del patron adaptador para proveedores OAuth.
 *
 * El motor de ejecucion y los controladores solo dependen de esta interfaz
 * (via ConnectorManager); agregar un proveedor nuevo significa escribir una
 * clase que la implemente y registrarla en ConnectorManager::$connectors,
 * sin tocar el motor ni los controladores existentes.
 */
interface ConnectorInterface
{
    /**
     * Slug estable del proveedor, p.ej. "github", "discord".
     */
    public function name(): string;

    /**
     * Scopes delegados minimos solicitados al proveedor.
     *
     * @return array<int, string>
     */
    public function scopes(): array;

    public function redirect(): RedirectResponse;

    /**
     * Intercambia el codigo de autorizacion por tokens y normaliza la
     * respuesta del proveedor a la forma esperada por Connection.
     *
     * @return array{
     *     provider_account_id: string,
     *     provider_account_name: ?string,
     *     access_token: string,
     *     refresh_token: ?string,
     *     token_type: ?string,
     *     expires_at: ?\Illuminate\Support\Carbon,
     *     scopes: array<int, string>,
     *     meta: array<string, mixed>,
     * }
     */
    public function handleCallback(Request $request): array;

    /**
     * Renueva el access_token usando el refresh_token cuando el proveedor lo soporta.
     * Debe devolver la Connection actualizada y persistida.
     */
    public function refreshToken(Connection $connection): Connection;

    public function supportsTokenRefresh(): bool;
}
