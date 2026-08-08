<?php

namespace App\Services\Connectors;

/**
 * Construye el catalogo de acciones disponibles recorriendo los conectores
 * registrados en ConnectorManager y quedandose con los que implementan
 * ActionExecutable. Agregar una accion nueva a un conector existente (o un
 * conector nuevo con acciones) aparece aca automaticamente, sin tocar esta
 * clase.
 */
class ActionCatalog
{
    public function __construct(protected ConnectorManager $connectors)
    {
    }

    /**
     * @return array<int, array{
     *     provider: string,
     *     actions: array<int, array{type: string, label: string, description: string, fields: array}>,
     * }>
     */
    public function all(): array
    {
        $catalog = [];

        foreach ($this->connectors->availableProviders() as $provider) {
            $connector = $this->connectors->make($provider);

            if (! $connector instanceof ActionExecutable) {
                continue;
            }

            $catalog[] = [
                'provider' => $provider,
                'actions' => $connector->actionTypes(),
            ];
        }

        return $catalog;
    }
}
