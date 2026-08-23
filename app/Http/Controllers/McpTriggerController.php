<?php

namespace App\Http\Controllers;

use App\Jobs\ExecuteAutomationJob;
use App\Models\Execution;
use App\Models\Trigger;
use App\Models\User;
use App\Services\Automations\ConditionEvaluator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class McpTriggerController extends Controller
{
    public function __invoke(
        Request $request,
        ConditionEvaluator $conditionEvaluator
    ): JsonResponse {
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
                'message' => 'Solicitud no autorizada.',
            ], 401);
        }

        $userEmail = (string) $request->header(
            'X-FlowHub-MCP-User'
        );

        if ($userEmail === '') {
            return response()->json([
                'message' =>
                    'No se pudo identificar la cuenta de FlowHub.',
            ], 401);
        }

        $user = User::query()
            ->where('email', $userEmail)
            ->first();

        if (
            ! $user ||
            ! $user->mcpConnections()
                ->where('client', 'claude_desktop')
                ->where('is_active', true)
                ->exists()
        ) {
            return response()->json([
                'message' =>
                    'Claude Desktop no está conectado a esta cuenta de FlowHub.',
            ], 403);
        }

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

        $trigger = Trigger::query()
            ->with('automation.conditions')
            ->where('type', 'mcp')
            ->whereHas(
                'automation',
                function ($query) use (
                    $validated,
                    $user
                ) {
                    $query
                        ->where(
                            'id',
                            $validated['automation_id']
                        )
                        ->where(
                            'user_id',
                            $user->id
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
