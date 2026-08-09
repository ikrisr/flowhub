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
 * Consumidor de la cola de automatizaciones.
 *
 * Recibe una Execution creada por el productor, comprueba las condiciones
 * y ejecuta las acciones de la automatización en orden.
 *
 * Si una acción falla, Laravel vuelve a intentar el Job aplicando backoff.
 * Las acciones que ya terminaron correctamente no se ejecutan nuevamente.
 */
class ExecuteAutomationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Máximo de intentos antes de considerar el Job fallido.
     */
    public int $tries = 3;

    /**
     * Espera progresiva entre reintentos.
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
        /*
         * PRIMER INTENTO
         *
         * La transición pending -> running se hace de forma atómica.
         * De esta forma dos workers no pueden reclamar al mismo tiempo
         * la misma ejecución.
         */
        if ($this->attempts() === 1) {
            $claimed = Execution::where('id', $this->execution->id)
                ->where('status', Execution::STATUS_PENDING)
                ->update([
                    'status' => Execution::STATUS_RUNNING,
                    'started_at' => now(),
                ]);

            if ($claimed === 0) {
                return;
            }
        } else {
            /*
             * REINTENTOS
             *
             * La ejecución ya fue reclamada anteriormente y permanece
             * en estado running mientras todavía existen reintentos.
             */
            $this->execution->refresh();

            if ($this->execution->status !== Execution::STATUS_RUNNING) {
                return;
            }
        }

        $this->execution->refresh();

        $automation = $this->execution
            ->automation()
            ->with([
                'conditions',
                'actions' => fn ($query) => $query->orderBy('position'),
            ])
            ->first();

        /*
         * Se utiliza el mismo evaluador de condiciones del productor.
         */
        if (! $conditionEvaluator->passes(
            $automation->conditions,
            $this->execution->input ?? []
        )) {
            $this->execution->update([
                'status' => Execution::STATUS_SUCCESS,
                'output' => [
                    'skipped' => true,
                    'reason' => 'Las condiciones no se cumplieron.',
                ],
                'error' => null,
                'finished_at' => now(),
            ]);

            return;
        }

        $stepOutputs = [];

        foreach ($automation->actions as $action) {
            /*
             * Buscamos si esta acción ya fue procesada anteriormente.
             */
            $step = ExecutionStep::where(
                'execution_id',
                $this->execution->id
            )
                ->where('action_id', $action->id)
                ->first();

            /*
             * IDEMPOTENCIA POR ACCIÓN
             *
             * Si esta acción ya terminó correctamente durante un intento
             * anterior, no se vuelve a ejecutar.
             */
            if ($step && $step->status === ExecutionStep::STATUS_SUCCESS) {
                $stepOutputs[] = [
                    'action' => "{$action->provider}.{$action->type}",
                    'output' => $step->output,
                ];

                continue;
            }

            /*
             * Resuelve marcadores como:
             *
             * {{trigger.issue.title}}
             *
             * antes de enviar los datos al proveedor.
             */
            $resolvedConfig = $templates->resolve(
                $action->config ?? [],
                $this->execution->input ?? []
            );

            /*
             * Primer intento de esta acción.
             */
            if (! $step) {
                $step = ExecutionStep::create([
                    'execution_id' => $this->execution->id,
                    'action_id' => $action->id,
                    'order' => $action->position,
                    'status' => ExecutionStep::STATUS_PENDING,
                    'input' => $resolvedConfig,
                    'attempts' => 1,
                    'started_at' => now(),
                ]);
            } else {
                /*
                 * La acción ya había fallado.
                 * Reutilizamos el mismo ExecutionStep para no llenar
                 * la bitácora con registros duplicados.
                 */
                $step->update([
                    'status' => ExecutionStep::STATUS_PENDING,
                    'input' => $resolvedConfig,
                    'error' => null,
                    'attempts' => ((int) $step->attempts) + 1,
                    'finished_at' => null,
                ]);

                $step->refresh();
            }

            try {
                $connector = $connectors->make($action->provider);

                if (! $connector instanceof ActionExecutable) {
                    throw new \RuntimeException(
                        "El conector [{$action->provider}] no soporta ejecutar acciones."
                    );
                }

                $connection = $automation->user
                    ->connections()
                    ->where('provider', $action->provider)
                    ->whereNull('revoked_at')
                    ->first();

                if (! $connection) {
                    throw new \RuntimeException(
                        "No hay una conexión activa de [{$action->provider}] para ejecutar esta acción."
                    );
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
                    'error' => null,
                    'finished_at' => now(),
                ]);

                $stepOutputs[] = [
                    'action' => "{$action->provider}.{$action->type}",
                    'output' => $result['output'] ?? null,
                ];
            } catch (Throwable $e) {
                Log::warning(
                    'ExecuteAutomationJob: fallo una accion',
                    [
                        'execution_id' => $this->execution->id,
                        'action_id' => $action->id,
                        'job_attempt' => $this->attempts(),
                        'step_attempt' => $step->attempts,
                        'error' => $e->getMessage(),
                    ]
                );

                $step->update([
                    'status' => ExecutionStep::STATUS_FAILED,
                    'error' => $e->getMessage(),
                    'finished_at' => now(),
                ]);

                /*
                 * La excepción debe continuar hacia Laravel.
                 *
                 * De esta forma el sistema de colas sabe que el Job falló
                 * y puede aplicar tries + backoff.
                 */
                throw $e;
            }
        }

        /*
         * Solo llegamos aquí cuando todas las acciones fueron exitosas.
         */
        $this->execution->update([
            'status' => Execution::STATUS_SUCCESS,
            'output' => $stepOutputs,
            'error' => null,
            'finished_at' => now(),
        ]);
    }

    /**
     * Laravel llama este método después de agotar todos los intentos.
     */
    public function failed(Throwable $exception): void
    {
        $this->execution->refresh();

        /*
         * Nunca convertir una ejecución exitosa en fallida.
         */
        if ($this->execution->status === Execution::STATUS_SUCCESS) {
            return;
        }

        $successfulSteps = $this->execution
            ->steps()
            ->where('status', ExecutionStep::STATUS_SUCCESS)
            ->with('action')
            ->get();

        $stepOutputs = $successfulSteps
            ->map(function (ExecutionStep $step) {
                if ($step->action) {
                    $actionName = "{$step->action->provider}.{$step->action->type}";
                } else {
                    $actionName = "action.{$step->action_id}";
                }

                return [
                    'action' => $actionName,
                    'output' => $step->output,
                ];
            })
            ->values()
            ->all();

        $this->execution->update([
            'status' => Execution::STATUS_FAILED,
            'output' => $stepOutputs,
            'error' => $exception->getMessage(),
            'finished_at' => now(),
        ]);

        Log::error(
            'ExecuteAutomationJob: reintentos agotados',
            [
                'execution_id' => $this->execution->id,
                'error' => $exception->getMessage(),
            ]
        );
    }
}
