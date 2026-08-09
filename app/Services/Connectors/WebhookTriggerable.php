<?php

namespace App\Services\Connectors;

use App\Models\Trigger;
use Illuminate\Http\Request;

/**
 * Capacidad opcional para conectores que pueden iniciar
 * automatizaciones mediante eventos recibidos por webhook.
 */
interface WebhookTriggerable
{
    /**
     * Eventos que el proveedor ofrece como disparadores.
     *
     * @return array<int, array{
     *     type: string,
     *     label: string,
     *     description: string
     * }>
     */
    public function webhookTriggerEvents(): array;

    /**
     * Comprueba si el webhook recibido corresponde
     * con el evento configurado en el Trigger.
     */
    public function matchesWebhookEvent(
        Request $request,
        Trigger $trigger
    ): bool;
}
