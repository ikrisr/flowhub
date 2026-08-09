<?php

namespace App\Services\Automations;

use App\Models\Automation;

class ActionSaver
{
    /**
     * Guarda las acciones de una automatización
     * respetando el orden definido por el usuario.
     */
    public function save(
        Automation $automation,
        array $actions = []
    ): void {
        // Eliminamos las acciones anteriores.
        $automation->actions()->delete();

        // Guardamos las acciones nuevas en orden.
        foreach ($actions as $position => $action) {
            $automation->actions()->create([
                'provider' => $action['provider'],
                'type' => $action['type'],
                'config' => $action['config'] ?? [],
                'position' => $position,
            ]);
        }
    }
}
