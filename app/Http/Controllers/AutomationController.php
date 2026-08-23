<?php

namespace App\Http\Controllers;

use App\Services\Automations\AutomationValidator;
use App\Services\Automations\TriggerSaver;
use App\Services\Automations\ActionSaver;
use App\Services\Automations\ConditionSaver;
use App\Services\Connectors\TriggerCatalog;
use App\Services\Connectors\ActionCatalog;
use App\Services\Connectors\ConnectorManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

class AutomationController extends Controller
{
    /**
     * Muestra las automatizaciones del usuario autenticado.
     */
    public function index(Request $request): Response
    {
        $automations = $request->user()
            ->automations()
            ->with(['trigger', 'conditions', 'actions'])
            ->latest()
            ->get();

        return Inertia::render('Automations/Index', [
            'automations' => $automations,
        ]);
    }

    /**
     * Muestra el formulario para crear una automatización.
     */
    public function create(
        ActionCatalog $actionCatalog,
        TriggerCatalog $triggerCatalog
    ): Response {
        return Inertia::render('Automations/Create', [
            'actionCatalog' => $actionCatalog->all(),
            'triggerCatalog' => $triggerCatalog->all(),
        ]);
    }

    /**
     * Muestra el detalle de una automatización.
     */
    public function show(
        Request $request,
        int $automation,
        ActionCatalog $actionCatalog
    ): Response {
        $automation = $request->user()
            ->automations()
            ->with([
                'trigger',
                'conditions',
                'actions',
                'executions' => fn($query) => $query
                    ->latest('id')
                    ->with([
                        'steps.action',
                    ]),
            ])
            ->findOrFail($automation);

        return Inertia::render('Automations/Show', [
            'automation' => $automation,
            'actionCatalog' => $actionCatalog->all(),
            'webhookBaseUrl' => config('app.webhook_url'),
        ]);
    }

    /**
     * Muestra el formulario de edición.
     */
    public function edit(
        Request $request,
        int $automation,
        ActionCatalog $actionCatalog,
        TriggerCatalog $triggerCatalog
    ): Response {
        $automation = $request->user()
            ->automations()
            ->with([
                'trigger',
                'conditions',
                'actions',
            ])
            ->findOrFail($automation);
        return Inertia::render('Automations/Edit', [
            'automation' => $automation,
            'actionCatalog' => $actionCatalog->all(),
            'triggerCatalog' => $triggerCatalog->all(),
        ]);
    }

    /**
     * Crea una automatización.
     */
    public function store(
        Request $request,
        ConnectorManager $connectors,
        AutomationValidator $validator,
        TriggerSaver $triggerSaver,
        ConditionSaver $conditionSaver,
        ActionSaver $actionSaver
    ) {
        Log::info(
            'STORE AUTOMATION RECIBIDO',
            $request->all()
        );

        $validated = $validator->validate(
            $request,
            $connectors
        );

        $automation = $request->user()
            ->automations()
            ->create([
                'name' => $validated['name'],
                'description' =>
                $validated['description'] ?? null,
                'is_active' => $validated['is_active'],
            ]);

        $triggerSaver->save(
            $automation,
            $validated['trigger']
        );

        $conditionSaver->save(
            $automation,
            $validated['conditions'] ?? []
        );

        $actionSaver->save(
            $automation,
            $validated['actions'] ?? []
        );

        return redirect()
            ->route('automations.show', $automation)
            ->with(
                'success',
                'Automatización creada correctamente.'
            );
    }

    /**
     * Actualiza una automatización.
     */
    public function update(
        Request $request,
        int $automation,
        ConnectorManager $connectors,
        AutomationValidator $validator,
        TriggerSaver $triggerSaver,
        ConditionSaver $conditionSaver,
        ActionSaver $actionSaver
    ) {
        $automation = $request->user()
            ->automations()
            ->with('trigger')
            ->findOrFail($automation);

        $validated = $validator->validate(
            $request,
            $connectors
        );

        $automation->update([
            'name' => $validated['name'],
            'description' =>
            $validated['description'] ?? null,
            'is_active' => $validated['is_active'],
        ]);

        $triggerSaver->save(
            $automation,
            $validated['trigger']
        );

        $conditionSaver->save(
            $automation,
            $validated['conditions'] ?? []
        );

        $actionSaver->save(
            $automation,
            $validated['actions'] ?? []
        );

        return redirect()
            ->route('automations.index')
            ->with(
                'success',
                'Automatización actualizada correctamente.'
            );
    }

    /**
     * Elimina una automatización.
     */
    public function destroy(
        Request $request,
        int $automation
    ) {
        $automation = $request->user()
            ->automations()
            ->findOrFail($automation);

        $automation->delete();

        return redirect()
            ->route('automations.index')
            ->with(
                'success',
                'Automatización eliminada correctamente.'
            );
    }
}
