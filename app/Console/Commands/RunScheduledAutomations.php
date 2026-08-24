<?php

namespace App\Console\Commands;

use App\Jobs\ExecuteAutomationJob;
use App\Models\Execution;
use App\Models\Trigger;
use App\Services\Automations\ConditionEvaluator;
use Cron\CronExpression;
use Illuminate\Console\Command;
use InvalidArgumentException;

class RunScheduledAutomations extends Command
{
    protected $signature = 'automations:run-scheduled';

    protected $description = 'Ejecuta las automatizaciones programadas que correspondan';

    public function handle(ConditionEvaluator $conditionEvaluator): int
    {
        $now = now()->startOfMinute();

        $triggers = Trigger::query()
            ->with(['automation.conditions'])
            ->where('type', 'schedule')
            ->whereHas('automation', function ($query) {
                $query->where('is_active', true);
            })
            ->get();

        $dispatched = 0;

        foreach ($triggers as $trigger) {
            if (! $this->isDue($trigger, $now)) {
                continue;
            }

            /*
             * Este es el "input" que tendrá una automatización programada.
             *
             * A diferencia de un webhook, aquí no viene información de
             * GitHub u otro proveedor. FlowHub genera los datos del horario.
             */
            $input = [
                'trigger' => 'schedule',
                'frequency' => $trigger->config['frequency'] ?? null,
                'scheduled_at' => $now->toIso8601String(),
            ];

            /*
             * Evaluamos las condiciones antes de publicar el Job,
             * igual que hacemos con los webhooks.
             */
            if (! $conditionEvaluator->passes(
                $trigger->automation->conditions,
                $input
            )) {
                $trigger->update([
                    'last_fired_at' => $now,
                ]);

                $this->line(
                    "Automatización {$trigger->automation_id}: condiciones no cumplidas."
                );

                continue;
            }

            /*
             * Creamos el registro de ejecución.
             */
            $execution = Execution::create([
                'automation_id' => $trigger->automation_id,
                'status' => Execution::STATUS_PENDING,
                'input' => $input,
            ]);

            /*
             * Publicamos el trabajo en RabbitMQ.
             *
             * La aplicación web / scheduler NO ejecuta las acciones.
             * El worker independiente será quien las ejecute.
             */
            ExecuteAutomationJob::dispatch($execution)
                ->onConnection('rabbitmq')
                ->onQueue('automations');

            /*
             * Guardamos cuándo se disparó para evitar ejecutar la misma
             * automatización varias veces durante el mismo periodo.
             */
            $trigger->update([
                'last_fired_at' => $now,
            ]);

            $dispatched++;

            $this->info(
                "Automatización {$trigger->automation_id} enviada a RabbitMQ."
            );
        }

        if ($dispatched === 0) {
            $this->line('No hay automatizaciones programadas para ejecutar ahora.');
        }

        return self::SUCCESS;
    }

    private function isDue(Trigger $trigger, $now): bool
    {
        $config = $trigger->config ?? [];

        $frequency = $config['frequency'] ?? null;

        $lastFiredAt = $trigger->last_fired_at;

        return match ($frequency) {
            'hourly' => $this->isHourlyDue(
                $now,
                $lastFiredAt
            ),

            'daily' => $this->isDailyDue(
                $config,
                $now,
                $lastFiredAt
            ),

            'custom' => $this->isCustomDue(
                $config,
                $now,
                $lastFiredAt
            ),

            default => false,
        };
    }

    private function isHourlyDue($now, $lastFiredAt): bool
    {
        /*
         * "Cada hora" significa al inicio de cada hora:
         * 08:00, 09:00, 10:00...
         */
        if ((int) $now->format('i') !== 0) {
            return false;
        }

        if (! $lastFiredAt) {
            return true;
        }

        return $lastFiredAt->format('Y-m-d H')
            !== $now->format('Y-m-d H');
    }

    private function isDailyDue(
        array $config,
        $now,
        $lastFiredAt
    ): bool {
        $time = $config['time'] ?? null;

        if (! $time) {
            return false;
        }

        /*
         * Los inputs type="time" normalmente llegan como HH:MM.
         */
        $configuredTime = substr($time, 0, 5);

        if ($now->format('H:i') !== $configuredTime) {
            return false;
        }

        if (! $lastFiredAt) {
            return true;
        }

        return $lastFiredAt->format('Y-m-d')
            !== $now->format('Y-m-d');
    }

    private function isCustomDue(
        array $config,
        $now,
        $lastFiredAt
    ): bool {
        $expression = $config['cron_expression'] ?? null;

        if (! $expression) {
            return false;
        }

        try {
            $cron = new CronExpression($expression);
        } catch (InvalidArgumentException) {
            return false;
        }

        if (! $cron->isDue($now, config('app.timezone'))) {
            return false;
        }

        if (! $lastFiredAt) {
            return true;
        }

        return $lastFiredAt->format('Y-m-d H:i')
            !== $now->format('Y-m-d H:i');
    }
}
