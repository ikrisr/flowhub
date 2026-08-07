<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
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

    public function create(): Response
    {
        return Inertia::render('Automations/Create');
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
    public function edit(Request $request, int $automation): Response
    {
        $automation = $request->user()
            ->automations()
            ->with(['trigger', 'conditions', 'actions'])
            ->findOrFail($automation);

        return Inertia::render('Automations/Edit', [
            'automation' => $automation,
        ]);
    }
    public function update(Request $request, int $automation)
    {
        $automation = $request->user()
            ->automations()
            ->with('trigger')
            ->findOrFail($automation);

        $validated = $request->validate([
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
                'in:github,discord',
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
        ]);

        $automation->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'is_active' => $validated['is_active'],
        ]);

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
    public function store(Request $request)
    {
        Log::info('STORE AUTOMATION RECIBIDO', $request->all());

        $validated = $request->validate([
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
                'in:github,discord',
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
        ]);

        $automation = $request->user()
            ->automations()
            ->create([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'is_active' => $validated['is_active'],
            ]);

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

        $automation->trigger()->create([
            'type' => $triggerType,

            'provider' =>
            $validated['trigger']['provider'] ?? null,

            'config' => $config,

            'webhook_token' =>
            $triggerType === 'webhook'
                ? (string) Str::uuid()
                : null,
        ]);


        return redirect()
            ->route('automations.index')
            ->with(
                'success',
                'Automatización creada correctamente.'
            );
    }
}
