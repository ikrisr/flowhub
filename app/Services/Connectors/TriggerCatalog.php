<?php

namespace App\Services\Connectors;

class TriggerCatalog
{
    public function __construct(
        protected ConnectorManager $connectors
    ) {
    }

    /**
     * Devuelve únicamente los proveedores que pueden
     * iniciar automatizaciones mediante webhook.
     */
    public function all(): array
    {
        $catalog = [];

        foreach (
            $this->connectors->availableProviders()
            as $provider
        ) {
            $connector =
                $this->connectors->make($provider);

            if (! $connector instanceof WebhookTriggerable) {
                continue;
            }

            $catalog[] = [
                'provider' => $provider,
                'events' =>
                    $connector->webhookTriggerEvents(),
            ];
        }

        return $catalog;
    }
}
