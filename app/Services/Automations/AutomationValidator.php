<?php

namespace App\Services\Automations;

use App\Services\Connectors\ConnectorManager;
use App\Services\Connectors\TriggerCatalog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AutomationValidator
{
    public function __construct(
        protected TriggerCatalog $triggerCatalog
    ) {
    }

    public function validate(
        Request $request,
        ConnectorManager $connectors
    ): array {
        /*
         * Proveedores disponibles para ejecutar acciones.
         */
        $availableProviders =
            $connectors->availableProviders();

        /*
         * Proveedores y eventos que realmente
         * pueden funcionar como disparadores webhook.
         */
        $triggerCatalog =
            collect($this->triggerCatalog->all());

        $triggerProviders =
            $triggerCatalog
                ->pluck('provider')
                ->values()
                ->all();

        $selectedProvider =
            $request->input('trigger.provider');

        $providerCatalog =
            $triggerCatalog->firstWhere(
                'provider',
                $selectedProvider
            );

        $availableEvents =
            collect($providerCatalog['events'] ?? [])
                ->pluck('type')
                ->values()
                ->all();

        /*
         * Proveedores que el usuario realmente tiene conectados
         * (con OAuth vigente, no revocado). Un disparador webhook
         * o una acción no pueden usar un proveedor sin conectar.
         */
        $connectedProviders = $request->user()
            ->connections()
            ->whereNull('revoked_at')
            ->pluck('provider')
            ->all();

        return $request->validate([

            /*
            |--------------------------------------------------------------------------
            | Automatización
            |--------------------------------------------------------------------------
            */

            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'is_active' => [
                'required',
                'boolean',
            ],

            /*
            |--------------------------------------------------------------------------
            | Disparador
            |--------------------------------------------------------------------------
            */

            'trigger.type' => [
                'required',
                'in:schedule,webhook,mcp',
            ],

            /*
             * Solo los webhooks necesitan proveedor.
             * MCP es un disparador propio de FlowHub.
             */
            'trigger.provider' => [
                'required_if:trigger.type,webhook',
                'nullable',
                Rule::in($triggerProviders),
                function ($attribute, $value, $fail) use ($request, $connectedProviders) {
                    if ($request->input('trigger.type') !== 'webhook' || ! $value) {
                        return;
                    }

                    if (! in_array($value, $connectedProviders, true)) {
                        $fail('No tenés esa aplicación conectada. Conectala en la sección de Conexiones antes de usarla como disparador.');
                    }
                },
            ],

            'trigger.config' => [
                'nullable',
                'array',
            ],

            /*
             * Evento del proveedor webhook.
             */
            'trigger.config.event' => [
                'required_if:trigger.type,webhook',
                'nullable',
                Rule::in($availableEvents),
            ],

            /*
             * Configuración del disparador programado.
             */
            'trigger.config.frequency' => [
                'required_if:trigger.type,schedule',
                'nullable',
                'in:hourly,daily,custom',
            ],

            'trigger.config.time' => [
                Rule::requiredIf(
                    fn () =>
                        $request->input('trigger.type') === 'schedule'
                        && $request->input(
                            'trigger.config.frequency'
                        ) === 'daily'
                ),
                'nullable',
                'date_format:H:i',
            ],

            'trigger.config.cron_expression' => [
                Rule::requiredIf(
                    fn () =>
                        $request->input('trigger.type') === 'schedule'
                        && $request->input(
                            'trigger.config.frequency'
                        ) === 'custom'
                ),
                'nullable',
                'string',
                'max:100',
            ],

            /*
            |--------------------------------------------------------------------------
            | Condiciones
            |--------------------------------------------------------------------------
            */

            'conditions' => [
                'nullable',
                'array',
            ],

            'conditions.*.field' => [
                'required',
                'string',
                'max:255',
            ],

            'conditions.*.operator' => [
                'required',
                'in:equals,not_equals,contains,not_contains,starts_with,ends_with,greater_than,greater_than_or_equal,less_than,less_than_or_equal,matches_regex',
            ],

            'conditions.*.value' => [
                'required',
                'string',
                'max:255',
            ],

            'conditions.*.logic' => [
                'nullable',
                'in:and,or',
            ],

            /*
            |--------------------------------------------------------------------------
            | Acciones
            |--------------------------------------------------------------------------
            */

            'actions' => [
                'required',
                'array',
                'min:1',
            ],

            'actions.*.provider' => [
                'required',
                Rule::in($availableProviders),
                function ($attribute, $value, $fail) use ($connectedProviders) {
                    if ($value && ! in_array($value, $connectedProviders, true)) {
                        $fail('No tenés esa aplicación conectada. Conectala en la sección de Conexiones antes de usarla en una acción.');
                    }
                },
            ],

            'actions.*.type' => [
                'required',
                'string',
                'max:100',
            ],

            'actions.*.config' => [
                'nullable',
                'array',
            ],
        ], [
            'actions.required' =>
                'Debés configurar al menos una acción.',

            'actions.min' =>
                'Debés configurar al menos una acción.',

            'actions.*.provider.required' =>
                'Seleccioná un servicio.',

            'actions.*.type.required' =>
                'Seleccioná una acción.',

            'trigger.provider.required_if' =>
                'Seleccioná el servicio del evento.',

            'trigger.config.event.required_if' =>
                'Seleccioná el evento que iniciará la automatización.',

            'trigger.config.time.required' =>
                'Seleccioná la hora de ejecución.',

            'trigger.config.cron_expression.required' =>
                'Ingresá la programación personalizada.',
        ]);
    }
}
