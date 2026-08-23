<?php

namespace App\Http\Controllers;

use App\Models\Execution;
use App\Services\Connectors\ActionCatalog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HistoryController extends Controller
{
    protected array $providerLabels = [
        'github' => 'GitHub',
        'discord' => 'Discord',
        'linkedin' => 'LinkedIn',
        'slack' => 'Slack',
        'gmail' => 'Gmail',
        'google_calendar' => 'Google Calendar',
    ];

    /**
     * Historial de ejecuciones de todas las automatizaciones del usuario,
     * con filtro opcional por aplicación (proveedor del disparador o de
     * alguna de las acciones).
     */
    public function index(Request $request, ActionCatalog $actionCatalog): Response
    {
        $provider = $request->string('provider')->toString() ?: null;

        $executions = Execution::query()
            ->whereHas(
                'automation',
                fn ($query) => $query->where('user_id', $request->user()->id)
            )
            ->when(
                $provider,
                fn ($query, $provider) => $query->whereHas(
                    'automation',
                    fn ($automation) => $automation->where(function ($query) use ($provider) {
                        $query->whereHas(
                            'trigger',
                            fn ($trigger) => $trigger->where('provider', $provider)
                        )->orWhereHas(
                            'actions',
                            fn ($actions) => $actions->where('provider', $provider)
                        );
                    })
                )
            )
            ->with([
                'automation.trigger',
                'automation.actions',
                'steps.action',
            ])
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('History/Index', [
            'executions' => $executions,
            'providers' => $this->availableProviders($request),
            'actionCatalog' => $actionCatalog->all(),
            'filters' => [
                'provider' => $provider,
            ],
        ]);
    }

    /**
     * Todas las aplicaciones que aparecen como disparador o como acción
     * en alguna automatización del usuario, para llenar el filtro.
     */
    protected function availableProviders(Request $request): array
    {
        $automations = $request->user()
            ->automations()
            ->with(['trigger:id,automation_id,provider', 'actions:id,automation_id,provider'])
            ->get();

        $providers = $automations
            ->flatMap(fn ($automation) => collect([$automation->trigger?->provider])
                ->merge($automation->actions->pluck('provider')))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        return $providers->map(fn ($provider) => [
            'value' => $provider,
            'label' => $this->providerLabels[$provider] ?? ucfirst($provider),
        ])->all();
    }
}
