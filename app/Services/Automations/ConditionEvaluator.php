<?php

namespace App\Services\Automations;

use Illuminate\Support\Collection;
use Illuminate\Support\Arr;

class ConditionEvaluator
{
    /**
     * Evalúa todas las condiciones de una automatización, combinándolas
     * secuencialmente de izquierda a derecha según el operador lógico
     * ('and'/'or') que cada condición trae en su propio campo `logic`
     * (el de la primera condición se ignora, no tiene con qué combinarse).
     *
     * Ej.: [A (and), B (or), C (and)] se evalúa como ((A and B) or C).
     * No hay agrupación con paréntesis; es la simplificación estándar
     * de builders tipo Zapier/Make para reglas "si esto y/o aquello".
     *
     * Si no hay condiciones, permite continuar.
     */
    public function passes(
        Collection $conditions,
        array $payload
    ): bool {
        if ($conditions->isEmpty()) {
            return true;
        }

        $result = null;

        foreach ($conditions as $condition) {
            $actualValue = Arr::get(
                $payload,
                $condition->field
            );

            $currentMatch = $this->matches(
                $actualValue,
                $condition->operator,
                $condition->value
            );

            $result = match (true) {
                is_null($result) => $currentMatch,

                $condition->logic === 'or' =>
                    $result || $currentMatch,

                default =>
                    $result && $currentMatch,
            };
        }

        return $result;
    }

    /**
     * Compara el valor recibido con la condición configurada.
     */
    protected function matches(
        mixed $actualValue,
        string $operator,
        mixed $expectedValue
    ): bool {
        $actual = mb_strtolower((string) $actualValue);
        $expected = mb_strtolower((string) $expectedValue);

        return match ($operator) {
            'equals' =>
                $actual === $expected,

            'not_equals' =>
                $actual !== $expected,

            'contains' =>
                str_contains($actual, $expected),

            'not_contains' =>
                ! str_contains($actual, $expected),

            'starts_with' =>
                str_starts_with($actual, $expected),

            'ends_with' =>
                str_ends_with($actual, $expected),

            'greater_than' =>
                is_numeric($actualValue) && is_numeric($expectedValue)
                    && (float) $actualValue > (float) $expectedValue,

            'greater_than_or_equal' =>
                is_numeric($actualValue) && is_numeric($expectedValue)
                    && (float) $actualValue >= (float) $expectedValue,

            'less_than' =>
                is_numeric($actualValue) && is_numeric($expectedValue)
                    && (float) $actualValue < (float) $expectedValue,

            'less_than_or_equal' =>
                is_numeric($actualValue) && is_numeric($expectedValue)
                    && (float) $actualValue <= (float) $expectedValue,

            'matches_regex' =>
                $this->matchesRegex((string) $actualValue, (string) $expectedValue),

            default => false,
        };
    }

    /**
     * Evalúa una expresión regular provista por el usuario.
     * Cualquier patrón inválido simplemente no matchea, en vez de
     * tumbar la ejecución con un warning de preg_match.
     */
    protected function matchesRegex(string $actual, string $pattern): bool
    {
        set_error_handler(fn () => true);

        try {
            $result = @preg_match($pattern, $actual);
        } finally {
            restore_error_handler();
        }

        return $result === 1;
    }
}
