<?php

namespace App\Services\Automations;

use App\Models\Automation;
use Illuminate\Support\Str;

class TriggerSaver
{
    public function save(
        Automation $automation,
        array $trigger
    ): void {
        $triggerType = $trigger['type'];

        /*
         * Conserva el secreto de firma si ya existía, para no
         * invalidar un webhook que el usuario ya configuró del
         * lado del proveedor (ej. GitHub) con el valor anterior.
         */
        $webhookSecret =
            $automation->trigger?->config['webhook_secret']
            ?? null;

        if (
            $triggerType === 'webhook'
            && ! $webhookSecret
        ) {
            $webhookSecret =
                Str::random(40);
        }

        $config = match ($triggerType) {

            /*
             * Disparador programado.
             */
            'schedule' => [
                'frequency' =>
                    $trigger['config']['frequency'] ?? null,

                'time' =>
                    $trigger['config']['time'] ?? null,

                'cron_expression' =>
                    $trigger['config']['cron_expression'] ?? null,
            ],

            /*
             * Disparador proveniente de cualquier
             * conector compatible con webhooks.
             */
            'webhook' => [
                'event' =>
                    $trigger['config']['event'] ?? null,

                'webhook_secret' =>
                    $webhookSecret,
            ],

            default => [],
        };

        /*
         * Conserva el token si ya existía.
         */
        $webhookToken =
            $automation->trigger?->webhook_token;

        /*
         * Genera un token único para nuevos webhooks.
         */
        if (
            $triggerType === 'webhook'
            && ! $webhookToken
        ) {
            $webhookToken =
                (string) Str::uuid();
        }

        /*
         * Los triggers programados no necesitan
         * una URL pública de webhook.
         */
        if ($triggerType !== 'webhook') {
            $webhookToken = null;
        }

        $automation->trigger()->updateOrCreate(
            [
                'automation_id' =>
                    $automation->id,
            ],
            [
                'type' =>
                    $triggerType,

                'provider' =>
                    $trigger['provider'] ?? null,

                'config' =>
                    $config,

                'webhook_token' =>
                    $webhookToken,
            ]
        );
    }
}
