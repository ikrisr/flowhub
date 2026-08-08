<?php

namespace App\Services\Connectors;

use InvalidArgumentException;

/**
 * Registro central de conectores (patron adaptador). El motor de ejecucion y
 * los controladores solo hablan con ConnectorInterface a traves de este
 * registro; agregar un proveedor nuevo es una linea en $connectors, no un
 * cambio al motor.
 */
class ConnectorManager
{
    /**
     * @var array<string, class-string<ConnectorInterface>>
     */
    protected array $connectors = [
        'github' => GitHubConnector::class,
        'discord' => DiscordConnector::class,
    ];

    /**
     * @var array<string, ConnectorInterface>
     */
    protected array $resolved = [];

    public function make(string $provider): ConnectorInterface
    {
        if (! isset($this->connectors[$provider])) {
            throw new InvalidArgumentException("No hay conector registrado para el proveedor [{$provider}].");
        }

        return $this->resolved[$provider] ??= app($this->connectors[$provider]);
    }

    /**
     * @return array<int, string>
     */
    public function availableProviders(): array
    {
        return array_keys($this->connectors);
    }
}
