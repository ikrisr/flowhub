<?php

namespace App\Jobs;

use App\Models\Execution;
use App\Models\ExecutionStep;
use App\Services\Connectors\ActionExecutable;
use App\Services\Connectors\ConnectorManager;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Arr;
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

    public function handle(ConnectorManager $connectors): void
    {
        // Idempotencia basica: si este mensaje se reprocesa (redelivery de
        // RabbitMQ) y la Execution ya quedo en un estado terminal, no la
        // volvemos a correr.
        if (in_array($this->execution->status, [Execution::STATUS_SUCCESS, Execution::STATUS_FAILED], true)) {
            return;
        }

        $automation = $this->execution->automation()
            ->with(['conditions', 'actions' => fn ($query) => $query->orderBy('position')])
            ->first();

        $this->execution->update([
            'status' => Execution::STATUS_RUNNING,
            'started_at' => now(),
        ]);

        if (! $this->conditionsPass($automation->conditions, $this->execution->input ?? [])) {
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

            $step = ExecutionStep::create([
                'execution_id' => $this->execution->id,
                'action_id' => $action->id,
                'order' => $action->position,
                'status' => ExecutionStep::STATUS_PENDING,
                'input' => $action->config,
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
                    $action->config,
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
     * Evaluador simple de condiciones AND: todas deben cumplirse contra el
     * input del disparador (dot-notation, p.ej. "issue.title"). Placeholder
     * minimo viable — coordinar con Persona A si su motor de condiciones
     * necesita soportar OR o expresiones mas ricas.
     *
     * @param  \Illuminate\Support\Collection<int, \App\Models\Condition>  $conditions
     */
    protected function conditionsPass($conditions, array $input): bool
    {
        foreach ($conditions as $condition) {
            $actual = Arr::get($input, $condition->field);

            $passes = match ($condition->operator) {
                'equals' => $actual == $condition->value,
                'not_equals' => $actual != $condition->value,
                'contains' => is_string($actual) && str_contains($actual, (string) $condition->value),
                'greater_than' => is_numeric($actual) && $actual > $condition->value,
                'less_than' => is_numeric($actual) && $actual < $condition->value,
                default => true,
            };

            if (! $passes) {
                return false;
            }
        }

        return true;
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
