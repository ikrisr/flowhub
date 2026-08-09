<?php

namespace App\Jobs;

use App\Models\Execution;
use App\Models\ExecutionStep;
use App\Services\Automations\ConditionEvaluator;
use App\Services\Automations\TemplateResolver;
use App\Services\Connectors\ActionExecutable;
use App\Services\Connectors\ConnectorManager;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Worker independiente (consumidor de la cola "automations"): recibe el aviso
 * de que un disparador se activo, evalua las Condition de la automatizacion y,
 * si pasan, ejecuta sus Action en orden contra las APIs de los proveedores
 * conectados, via ConnectorManager. Se corre aparte de la app web con
 * `php artisan queue:work rabbitmq`.
 *
 * Contrato del mensaje: solo lleva el ID de la Execution ya creada por el
 * productor (p.ej. WebhookController) — el Job carga desde ahi la automation,
 * sus condiciones/acciones y el input crudo del disparador. Mantiene el
 * mensaje minimo y evita duplicar datos que ya viven en la base.
 */
class ExecuteAutomationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Cantidad de intentos antes de que Laravel lo mande a failed_jobs
     * (y, desde ahi, a la cola DLQ configurada en config/queue.php).
     */
    public int $tries = 3;

    /**
     * Backoff progresivo entre reintentos (segundos), para no golpear de
     * inmediato una API que esta rechazando por rate limit o caida temporal.
     */
    public array $backoff = [10, 30, 90];

    public function __construct(protected Execution $execution)
    {
    }

    public function handle(
        ConnectorManager $connectors,
        ConditionEvaluator $conditionEvaluator,
        TemplateResolver $templates
    ): void {
        // Idempotencia: transicion  pending -> running. Un simple
        // "leer estado, decidir, escribir" deja una carrera abierta (dos
        // workers pueden leer "pending" casi al mismo tiempo y los dos
        // ejecutar la cadena completa). 
        // Este UPDATE condicional solo afecta
        // la fila si sigue en pending; si otro worker ya la tomo (redelivery
        // de RabbitMQ, o dos queue:work en paralelo), afecta 0 filas y no
        // reprocesamos — evita duplicar acciones reales (correos, mensajes).
        $claimed = Execution::where('id', $this->execution->id)
            ->where('status', Execution::STATUS_PENDING)
            ->update([
                'status' => Execution::STATUS_RUNNING,
                'started_at' => now(),
            ]);

        if ($claimed === 0) {
            return;
        }

        $this->execution->refresh();

        $automation = $this->execution->automation()
            ->with(['conditions', 'actions' => fn ($query) => $query->orderBy('position')])
            ->first();

        if (! $conditionEvaluator->passes($automation->conditions, $this->execution->input ?? [])) {
            $this->execution->update([
                'status' => Execution::STATUS_SUCCESS,
                'output' => ['skipped' => true, 'reason' => 'Las condiciones no se cumplieron.'],
                'finished_at' => now(),
            ]);

            return;
        }

        $stepOutputs = [];
        $chainFailed = false;

        foreach ($automation->actions as $action) {
            if ($chainFailed) {
                ExecutionStep::create([
                    'execution_id' => $this->execution->id,
                    'action_id' => $action->id,
                    'order' => $action->position,
                    'status' => ExecutionStep::STATUS_SKIPPED,
                ]);

                continue;
            }

            // Sustituye los marcadores {{trigger.campo}} de la config por los
            // datos reales del disparador antes de ejecutar y de dejar
            // registro en la bitacora, para que ambos reflejen lo que en
            // verdad se envio al proveedor.
            $resolvedConfig = $templates->resolve(
                $action->config ?? [],
                $this->execution->input ?? []
            );

            $step = ExecutionStep::create([
                'execution_id' => $this->execution->id,
                'action_id' => $action->id,
                'order' => $action->position,
                'status' => ExecutionStep::STATUS_PENDING,
                'input' => $resolvedConfig,
                'started_at' => now(),
                'attempts' => 1,
            ]);

            try {
                $connector = $connectors->make($action->provider);

                if (! $connector instanceof ActionExecutable) {
                    throw new \RuntimeException("El conector [{$action->provider}] no soporta ejecutar acciones.");
                }

                $connection = $automation->user
                    ->connections()
                    ->where('provider', $action->provider)
                    ->whereNull('revoked_at')
                    ->first();

                if (! $connection) {
                    throw new \RuntimeException("No hay una conexión activa de [{$action->provider}] para ejecutar esta acción.");
                }

                $result = $connector->execute(
                    $action->type,
                    $resolvedConfig,
                    $this->execution->input ?? [],
                    $connection
                );

                $step->update([
                    'status' => ExecutionStep::STATUS_SUCCESS,
                    'output' => $result['output'] ?? null,
                    'finished_at' => now(),
                ]);

                $stepOutputs[] = ['action' => "{$action->provider}.{$action->type}", 'output' => $result['output'] ?? null];
            } catch (Throwable $e) {
                Log::warning('ExecuteAutomationJob: fallo una accion', [
                    'execution_id' => $this->execution->id,
                    'action_id' => $action->id,
                    'error' => $e->getMessage(),
                ]);

                $step->update([
                    'status' => ExecutionStep::STATUS_FAILED,
                    'error' => $e->getMessage(),
                    'finished_at' => now(),
                ]);

                $chainFailed = true;
            }
        }

        if ($chainFailed) {
            $this->execution->update([
                'status' => Execution::STATUS_FAILED,
                'output' => $stepOutputs,
                'error' => $this->execution->steps()->where('status', ExecutionStep::STATUS_FAILED)->value('error'),
                'finished_at' => now(),
            ]);

            return;
        }

        $this->execution->update([
            'status' => Execution::STATUS_SUCCESS,
            'output' => $stepOutputs,
            'finished_at' => now(),
        ]);
    }

    /**
     * Laravel llama esto cuando se agotan los $tries. Deja la Execution en un
     * estado terminal visible en la bitácora en vez de perder el fallo.
     */
    public function failed(Throwable $exception): void
    {
        $this->execution->update([
            'status' => Execution::STATUS_FAILED,
            'error' => $exception->getMessage(),
            'finished_at' => now(),
        ]);
    }
}
