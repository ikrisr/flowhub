<?php

namespace App\Services\Automations;

use App\Models\Automation;
use Illuminate\Support\Str;

class TriggerSaver
{
    /**
     * Guarda o actualiza el disparador de una automatización.
     */
    public function save(
        Automation $automation,
        array $trigger
    ): void {
        $triggerType = $trigger['type'];

        $existingTrigger =
            $automation->trigger;

        $existingType =
            $existingTrigger?->type;

        /*
         * El secreto criptográfico pertenece únicamente
         * a disparadores webhook.
         */
        $webhookSecret =
            $existingType === 'webhook'
                ? (
                    $existingTrigger?->config[
                        'webhook_secret'
                    ] ?? null
                )
                : null;

        if (
            $triggerType === 'webhook'
            && ! $webhookSecret
        ) {
            $webhookSecret =
                Str::random(40);
        }

        /*
         * Configuración específica de cada tipo
         * de disparador.
         */
        $config = match ($triggerType) {

            /*
             * Disparador programado.
             */
            'schedule' => [
                'frequency' =>
                    $trigger['config']['frequency']
                    ?? null,

                'time' =>
                    $trigger['config']['time']
                    ?? null,

                'cron_expression' =>
                    $trigger['config']['cron_expression']
                    ?? null,
            ],

            /*
             * Disparador por webhook.
             */
            'webhook' => [
                'event' =>
                    $trigger['config']['event']
                    ?? null,

                'webhook_secret' =>
                    $webhookSecret,
            ],

            /*
             * MCP no necesita configuración adicional.
             * Su identificación se realiza mediante
             * un token único.
             */
            'mcp' => [],

            default => [],
        };

        /*
         * Tanto webhook como MCP necesitan un
         * token público difícil de adivinar.
         */
        $token = null;

        if (
            in_array(
                $triggerType,
                ['webhook', 'mcp'],
                true
            )
        ) {
            /*
             * Si estamos editando una automatización
             * del mismo tipo, conservamos su token.
             */
            if (
                $existingType === $triggerType
                && $existingTrigger?->webhook_token
            ) {
                $token =
                    $existingTrigger->webhook_token;
            } else {
                /*
                 * Si es nuevo o cambió de tipo,
                 * generamos un token diferente.
                 */
                $token =
                    (string) Str::uuid();
            }
        }

        $automation->trigger()->updateOrCreate(
            [
                'automation_id' =>
                    $automation->id,
            ],
            [
                'type' =>
                    $triggerType,

                /*
                 * MCP y schedule no pertenecen
                 * a ningún proveedor externo.
                 */
                'provider' =>
                    $triggerType === 'webhook'
                        ? ($trigger['provider'] ?? null)
                        : null,

                'config' =>
                    $config,

                /*
                 * Reutilizamos esta columna para el
                 * token público de webhook o MCP.
                 */
                'webhook_token' =>
                    $token,
            ]
        );
    }
}
