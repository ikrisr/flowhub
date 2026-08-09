<?php

namespace App\Services\Automations;

use Illuminate\Support\Arr;

/**
 * Resuelve marcadores {{trigger.campo.anidado}} dentro de la config de una
 * accion, sustituyendolos por el valor real tomado del input del disparador
 * (el mismo payload que ya usa ConditionEvaluator, con notacion de puntos:
 * p.ej. "issue.title" -> {{trigger.issue.title}}).
 */
class TemplateResolver
{
    private const PATTERN = '/\{\{\s*trigger\.([a-zA-Z0-9_.]+)\s*\}\}/';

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
            fn (array $matches) => $this->stringify(
                Arr::get($input, $matches[1])
            ),
            $value
        );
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
