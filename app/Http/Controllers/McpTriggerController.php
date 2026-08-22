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
        string $token,
        ConditionEvaluator $conditionEvaluator
    ): JsonResponse {
        $trigger = Trigger::query()
            ->with('automation.conditions')
            ->where('type', 'mcp')
            ->where('webhook_token', $token)
            ->firstOrFail();

        if (! $trigger->automation->is_active) {
            return response()->json([
                'message' => 'Automation is inactive.',
            ], 409);
        }

        $payload = $request->validate([
            'payload' => ['nullable', 'array'],
        ]);

        $input = $payload['payload'] ?? [];

        if (! $conditionEvaluator->passes(
            $trigger->automation->conditions,
            $input
        )) {
            $trigger->update([
                'last_fired_at' => now(),
            ]);

            return response()->json([
                'message' =>
                    'MCP trigger received, but conditions were not met.',
            ], 200);
        }

        $execution = Execution::create([
            'automation_id' => $trigger->automation_id,
            'status' => Execution::STATUS_PENDING,
            'input' => $input,
        ]);

        $trigger->update([
            'last_fired_at' => now(),
        ]);

        ExecuteAutomationJob::dispatch($execution)
            ->onConnection('rabbitmq')
            ->onQueue('automations');

        return response()->json([
            'message' => 'MCP trigger received.',
            'execution_id' => $execution->id,
        ], 202);
    }
}
