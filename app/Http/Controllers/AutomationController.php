<?php

namespace App\Http\Controllers;

use App\Services\Connectors\ActionCatalog;
use App\Services\Connectors\ConnectorManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AutomationController extends Controller
{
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

    public function create(ConnectorManager $connectors, ActionCatalog $catalog): Response
    {
        return Inertia::render('Automations/Create', [
            'providers' => $connectors->availableProviders(),
            'actionCatalog' => $catalog->all(),
        ]);
    }

    public function show(Request $request, int $automation): Response
    {
        $automation = $request->user()
            ->automations()
            ->with(['trigger', 'conditions', 'actions', 'executions'])
            ->findOrFail($automation);

        return Inertia::render('Automations/Show', [
            'automation' => $automation,
        ]);
    }

    public function edit(Request $request, int $automation, ConnectorManager $connectors, ActionCatalog $catalog): Response
    {
        $automation = $request->user()
            ->automations()
            ->with(['trigger', 'conditions', 'actions'])
            ->findOrFail($automation);

        return Inertia::render('Automations/Edit', [
            'automation' => $automation,
            'providers' => $connectors->availableProviders(),
            'actionCatalog' => $catalog->all(),
        ]);
    }

    public function update(Request $request, int $automation, ConnectorManager $connectors)
    {
        $automation = $request->user()
            ->automations()
            ->with('trigger')
            ->findOrFail($automation);

        $validated = $this->validateAutomation($request, $connectors);

        $automation->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'is_active' => $validated['is_active'],
        ]);

        $this->saveTrigger($automation, $validated);
        $this->saveActions($automation, $validated);

        return redirect()
            ->route('automations.index')
            ->with('success', 'Automatización actualizada correctamente.');
    }

    public function destroy(Request $request, int $automation)
    {
        $automation = $request->user()
            ->automations()
            ->findOrFail($automation);

        $automation->delete();

        return redirect()
            ->route('automations.index')
            ->with('success', 'Automatización eliminada correctamente.');
    }

    public function store(Request $request, ConnectorManager $connectors)
    {
        Log::info('STORE AUTOMATION RECIBIDO', $request->all());

        $validated = $this->validateAutomation($request, $connectors);

        $automation = $request->user()
            ->automations()
            ->create([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'is_active' => $validated['is_active'],
            ]);

        $this->saveTrigger($automation, $validated);
        $this->saveActions($automation, $validated);

        return redirect()
            ->route('automations.index')
            ->with(
                'success',
                'Automatización creada correctamente.'
            );
    }

    protected function validateAutomation(Request $request, ConnectorManager $connectors): array
    {
        $availableProviders = $connectors->availableProviders();

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_active' => ['required', 'boolean'],

            'trigger.type' => [
                'required',
                'in:schedule,webhook,polling',
            ],

            'trigger.provider' => [
                'required_if:trigger.type,webhook',
                'nullable',
                Rule::in($availableProviders),
            ],

            'trigger.config' => [
                'nullable',
                'array',
            ],

            'trigger.config.frequency' => [
                'required_if:trigger.type,schedule',
                'nullable',
                'in:hourly,daily,weekly,custom',
            ],

            'trigger.config.time' => [
                'nullable',
                'date_format:H:i',
            ],

            'trigger.config.cron_expression' => [
                'nullable',
                'string',
                'max:100',
            ],

            'actions' => ['nullable', 'array'],
            'actions.*.provider' => ['required', Rule::in($availableProviders)],
            'actions.*.type' => ['required', 'string', 'max:100'],
            'actions.*.config' => ['nullable', 'array'],
        ]);
    }

    protected function saveTrigger($automation, array $validated): void
    {
        $triggerType = $validated['trigger']['type'];

        $config = match ($triggerType) {
            'schedule' => [
                'frequency' =>
                $validated['trigger']['config']['frequency'] ?? null,

                'time' =>
                $validated['trigger']['config']['time'] ?? null,

                'cron_expression' =>
                $validated['trigger']['config']['cron_expression'] ?? null,
            ],

            'webhook' => [],

            'polling' => [],

            default => [],
        };

        $webhookToken = $automation->trigger?->webhook_token;

        if ($triggerType === 'webhook' && ! $webhookToken) {
            $webhookToken = (string) Str::uuid();
        }

        if ($triggerType !== 'webhook') {
            $webhookToken = null;
        }

        $automation->trigger()->updateOrCreate(
            [
                'automation_id' => $automation->id,
            ],
            [
                'type' => $triggerType,
                'provider' => $validated['trigger']['provider'] ?? null,
                'config' => $config,
                'webhook_token' => $webhookToken,
            ]
        );
    }

    /**
     * Reemplaza el conjunto de acciones de la automatización por el recibido
     * en el formulario, preservando el orden en que llegaron.
     */
    protected function saveActions($automation, array $validated): void
    {
        $automation->actions()->delete();

        foreach ($validated['actions'] ?? [] as $position => $action) {
            $automation->actions()->create([
                'provider' => $action['provider'],
                'type' => $action['type'],
                'config' => $action['config'] ?? [],
                'position' => $position,
            ]);
        }
    }
}
