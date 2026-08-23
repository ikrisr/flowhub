<?php

namespace App\Http\Controllers;

use App\Jobs\ExecuteAutomationJob;
use App\Models\Execution;
use App\Models\Trigger;
use App\Services\Automations\ConditionEvaluator;
use App\Services\Connectors\ConnectorManager;
use App\Services\Connectors\WebhookTriggerable;
use App\Services\Connectors\WebhookVerifiable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    public function __invoke(
        Request $request,
        string $provider,
        string $webhookToken,
        ConditionEvaluator $conditionEvaluator,
        ConnectorManager $connectorManager
    ): JsonResponse {
        $this->normalizeFormEncodedPayload($request);

        /*
         * Buscamos el trigger utilizando el proveedor
         * y el token único de la automatización.
         */
        $trigger = Trigger::query()
            ->with('automation.conditions')
            ->where('type', 'webhook')
            ->where('provider', $provider)
            ->where(
                'webhook_token',
                $webhookToken
            )
            ->firstOrFail();

        /*
         * No ejecutamos automatizaciones desactivadas.
         */
        if (! $trigger->automation->is_active) {
            return response()->json([
                'message' =>
                    'Automation is inactive.',
            ], 409);
        }

        /*
         * Obtenemos el conector correspondiente
         * desde el registro central.
         */
        $connector =
            $connectorManager->make($provider);

        /*
         * El proveedor debe tener capacidad
         * para funcionar como disparador.
         */
        if (! $connector instanceof WebhookTriggerable) {
            return response()->json([
                'message' =>
                    'Provider does not support webhook triggers.',
            ], 422);
        }

        /*
         * Si el proveedor soporta verificación
         * criptográfica de webhooks, verificamos
         * la firma antes de continuar.
         */
        if (
            $connector instanceof WebhookVerifiable
            && ! $connector->verifyWebhookSignature(
                $request,
                $trigger
            )
        ) {
            return response()->json([
                'message' =>
                    'Invalid webhook signature.',
            ], 401);
        }

        /*
         * El propio conector determina si el
         * evento recibido corresponde con el
         * evento configurado.
         */
        if (
            ! $connector->matchesWebhookEvent(
                $request,
                $trigger
            )
        ) {
            return response()->json([
                'message' =>
                    'Webhook received, but the event does not match the configured trigger.',
            ], 200);
        }

        $payload = $request->all();

        /*
         * Evaluamos las condiciones opcionales.
         */
        if (
            ! $conditionEvaluator->passes(
                $trigger->automation->conditions,
                $payload
            )
        ) {
            $trigger->update([
                'last_fired_at' => now(),
            ]);

            return response()->json([
                'message' =>
                    'Webhook received, but conditions were not met.',
            ], 200);
        }

        /*
         * Creamos una ejecución pendiente.
         */
        $execution = Execution::create([
            'automation_id' =>
                $trigger->automation_id,

            'status' =>
                'pending',

            'input' =>
                $payload,
        ]);

        /*
         * Registramos cuándo se disparó.
         */
        $trigger->update([
            'last_fired_at' => now(),
        ]);

        /*
         * Publicamos el trabajo en RabbitMQ.
         */
        ExecuteAutomationJob::dispatch(
            $execution
        )
            ->onConnection('rabbitmq')
            ->onQueue('automations');

        return response()->json([
            'message' =>
                'Webhook received.',

            'execution_id' =>
                $execution->id,
        ], 202);
    }

    /**
     * GitHub (y otros proveedores como Slack) pueden mandar el webhook con
     * "Content type: application/x-www-form-urlencoded" en vez de JSON -el
     * payload real viaja igual, pero adentro de un campo de formulario
     * llamado "payload" en vez de ir directo en el body-. Si no lo
     * desempaquetamos acá, $request->input('action') y el resto de los
     * campos del evento salen null y la automatización nunca dispara,
     * aunque GitHub muestre la entrega como "200 OK".
     */
    private function normalizeFormEncodedPayload(Request $request): void
    {
        if ($request->isJson() || ! $request->has('payload')) {
            return;
        }

        $decoded = json_decode($request->input('payload'), true);

        if (is_array($decoded)) {
            $request->replace($decoded);
        }
    }
}
