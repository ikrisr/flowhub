<?php

namespace App\Services\Automations;

use Illuminate\Support\Collection;
use Illuminate\Support\Arr;

class ConditionEvaluator
{
    /**
     * Evalúa todas las condiciones de una automatización.
     *
     * Si no hay condiciones, permite continuar.
     * Si hay condiciones, todas deben cumplirse.
     */
    public function passes(
        Collection $conditions,
        array $payload
    ): bool {
        if ($conditions->isEmpty()) {
            return true;
        }

        foreach ($conditions as $condition) {
            $actualValue = Arr::get(
                $payload,
                $condition->field
            );

            if (! $this->matches(
                $actualValue,
                $condition->operator,
                $condition->value
            )) {
                return false;
            }
        }

        return true;
    }

    /**
     * Compara el valor recibido con la condición configurada.
     */
    protected function matches(
        mixed $actualValue,
        string $operator,
        mixed $expectedValue
    ): bool {
        return match ($operator) {
            'equals' =>
                (string) $actualValue === (string) $expectedValue,

            'not_equals' =>
                (string) $actualValue !== (string) $expectedValue,

            'contains' =>
                str_contains(
                    (string) $actualValue,
                    (string) $expectedValue
                ),

            default => false,
        };
    }
}
