<?php

namespace App\Services\Automations;

use Carbon\Carbon;
use Illuminate\Support\Arr;
use Throwable;

/**
 * Resuelve marcadores {{trigger.campo.anidado}} dentro de la config de una
 * accion, sustituyendolos por el valor real tomado del input del disparador
 * (el mismo payload que ya usa ConditionEvaluator, con notacion de puntos:
 * p.ej. "issue.title" -> {{trigger.issue.title}}).
 *
 * Tambien soporta desplazar fechas: {{trigger.issue.created_at + 30m}} toma
 * el valor, lo interpreta como fecha y le suma/resta el offset antes de
 * sustituirlo (en ISO 8601) — util para, por ejemplo, que el "fin" de un
 * evento de Google Calendar no quede igual al "inicio". Unidades: s, m, h,
 * d, w (segundos, minutos, horas, dias, semanas).
 */
class TemplateResolver
{
    private const PATTERN = '/\{\{\s*trigger\.([a-zA-Z0-9_.]+)\s*(?:([+-])\s*(\d+)\s*([smhdw]))?\s*\}\}/';

    private const UNITS = [
        's' => 'addSeconds',
        'm' => 'addMinutes',
        'h' => 'addHours',
        'd' => 'addDays',
        'w' => 'addWeeks',
    ];

    /**
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function resolve(array $config, array $input): array
    {
        return $this->resolveValue($config, $input);
    }

    private function resolveValue(mixed $value, array $input): mixed
    {
        if (is_array($value)) {
            return array_map(
                fn ($item) => $this->resolveValue($item, $input),
                $value
            );
        }

        if (! is_string($value)) {
            return $value;
        }

        return preg_replace_callback(
            self::PATTERN,
            fn (array $matches) => $this->resolveMatch($matches, $input),
            $value
        );
    }

    /**
     * @param  array<int, string>  $matches
     * @param  array<string, mixed>  $input
     */
    private function resolveMatch(array $matches, array $input): string
    {
        $raw = Arr::get($input, $matches[1]);

        $hasOffset = ($matches[2] ?? '') !== '';

        if (! $hasOffset) {
            return $this->stringify($raw);
        }

        return $this->applyDateOffset(
            $raw,
            $matches[2],
            (int) $matches[3],
            $matches[4]
        );
    }

    /**
     * Si el valor no se puede interpretar como fecha, se devuelve tal cual
     * (sin el offset) en vez de romper la ejecucion — el usuario escribio
     * mal el marcador o el campo del disparador no es una fecha.
     */
    private function applyDateOffset(mixed $raw, string $sign, int $amount, string $unit): string
    {
        try {
            $date = Carbon::parse($this->stringify($raw));
        } catch (Throwable) {
            return $this->stringify($raw);
        }

        $method = self::UNITS[$unit];

        if ($sign === '-') {
            $amount = -$amount;
        }

        return $date->{$method}($amount)->toIso8601String();
    }

    /**
     * Los marcadores viven dentro de texto, asi que el valor sustituido
     * siempre tiene que terminar siendo string.
     */
    private function stringify(mixed $value): string
    {
        return match (true) {
            is_array($value) => json_encode($value),
            is_bool($value) => $value ? '1' : '0',
            is_null($value) => '',
            default => (string) $value,
        };
    }
}
