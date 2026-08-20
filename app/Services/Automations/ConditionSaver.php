<?php

namespace App\Services\Automations;

use App\Models\Automation;

class ConditionSaver
{
    /**
     * Guarda las condiciones de una automatización.
     */
    public function save(Automation $automation, array $conditions = []): void
    {
        // Eliminamos las condiciones anteriores.
        $automation->conditions()->delete();

        // Guardamos las condiciones nuevas respetando su orden.
        foreach ($conditions as $position => $condition) {
            $automation->conditions()->create([
                'field' => $condition['field'],
                'operator' => $condition['operator'],
                'value' => $condition['value'],
                'position' => $position,
                // Ignorado por el evaluador en la primera condición.
                'logic' => $condition['logic'] ?? 'and',
            ]);
        }
    }
}
