<?php

namespace App\Http\Controllers;

use App\Jobs\ExecuteAutomationJob;
use App\Models\Execution;
use App\Models\Trigger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    public function __invoke(
        Request $request,
        string $provider,
        string $webhookToken
    ): JsonResponse {
        $trigger = Trigger::query()
            ->with('automation')
            ->where('type', 'webhook')
            ->where('provider', $provider)
            ->where('webhook_token', $webhookToken)
            ->firstOrFail();

        if (! $trigger->automation->is_active) {
            return response()->json([
                'message' => 'Automation is inactive.',
            ], 409);
        }

        $payload = $request->all();

        $execution = Execution::create([
            'automation_id' => $trigger->automation_id,
            'status' => 'pending',
            'input' => $payload,
        ]);

        $trigger->update([
            'last_fired_at' => now(),
        ]);

        // Publica el trabajo en la cola y responde de inmediato: la cadena de
        // acciones la corre el worker (ExecuteAutomationJob), no esta petición.
        ExecuteAutomationJob::dispatch($execution)->onConnection('rabbitmq');

        return response()->json([
            'message' => 'Webhook received.',
            'execution_id' => $execution->id,
        ], 202);
    }
}
