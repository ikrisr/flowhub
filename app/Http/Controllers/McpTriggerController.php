<?php

namespace App\Http\Controllers;

use App\Jobs\ExecuteAutomationJob;
use App\Models\Execution;
use App\Models\Trigger;
use App\Services\Automations\ConditionEvaluator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class McpTriggerController extends Controller
{
    public function __invoke(
        Request $request,
        ConditionEvaluator $conditionEvaluator
    ): JsonResponse {
        /*
         * Verifica que la solicitud venga del servidor MCP
         * autorizado de FlowHub.
         */
        $configuredSecret = (string) config('mcp.secret');

        $receivedSecret = (string) $request->header(
            'X-FlowHub-MCP-Secret'
        );

        if (
            $configuredSecret === '' ||
            $receivedSecret === '' ||
            ! hash_equals(
                $configuredSecret,
                $receivedSecret
            )
        ) {
            return response()->json([
                'message' => 'Solicitud MCP no autorizada.',
            ], 401);
        }

        /*
         * El servidor MCP también indica internamente
         * a qué usuario de FlowHub pertenece la conexión.
         *
         * Este dato no lo escribe ni lo ve el usuario
         * durante el uso normal.
         */
        $userEmail = (string) $request->header(
            'X-FlowHub-MCP-User'
        );

        if ($userEmail === '') {
            return response()->json([
                'message' =>
                    'No se pudo identificar al usuario de FlowHub.',
            ], 401);
        }

        /*
         * Claude trabajará internamente con el ID de la
         * automatización. Más adelante agregaremos una
         * herramienta que permitirá buscar automatizaciones
         * por nombre sin que el usuario tenga que conocer el ID.
         */
        $validated = $request->validate([
            'automation_id' => [
                'required',
                'integer',
            ],

            'payload' => [
                'nullable',
                'array',
            ],
        ]);

        /*
         * Busca la automatización únicamente dentro del
         * espacio privado del usuario conectado.
         */
        $trigger = Trigger::query()
            ->with('automation.conditions')
            ->where('type', 'mcp')
            ->whereHas(
                'automation',
                function ($query) use (
                    $validated,
                    $userEmail
                ) {
                    $query
                        ->where(
                            'id',
                            $validated['automation_id']
                        )
                        ->whereHas(
                            'user',
                            function ($userQuery) use (
                                $userEmail
                            ) {
                                $userQuery->where(
                                    'email',
                                    $userEmail
                                );
                            }
                        );
                }
            )
            ->first();

        if (! $trigger) {
            return response()->json([
                'message' =>
                    'No se encontró la automatización solicitada.',
            ], 404);
        }

        if (! $trigger->automation->is_active) {
            return response()->json([
                'message' =>
                    'La automatización está pausada.',
            ], 409);
        }

        $input = $validated['payload'] ?? [];

        /*
         * Comprueba los filtros configurados.
         */
        if (! $conditionEvaluator->passes(
            $trigger->automation->conditions,
            $input
        )) {
            $trigger->update([
                'last_fired_at' => now(),
            ]);

            return response()->json([
                'message' =>
                    'La automatización recibió los datos, pero los filtros no se cumplieron.',
            ], 200);
        }

        /*
         * Crea la ejecución.
         */
        $execution = Execution::create([
            'automation_id' =>
                $trigger->automation_id,

            'status' =>
                Execution::STATUS_PENDING,

            'input' =>
                $input,
        ]);

        $trigger->update([
            'last_fired_at' => now(),
        ]);

        /*
         * Continúa de forma asíncrona mediante RabbitMQ.
         */
        ExecuteAutomationJob::dispatch($execution)
            ->onConnection('rabbitmq')
            ->onQueue('automations');

        return response()->json([
            'message' =>
                'Automatización iniciada correctamente.',

            'automation' =>
                $trigger->automation->name,

            'execution_id' =>
                $execution->id,
        ], 202);
    }
}
