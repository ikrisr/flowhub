<?php

namespace App\Http\Controllers;

use App\Services\Connectors\ActionCatalog;
use App\Services\Connectors\ConnectorManager;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(
        Request $request,
        ConnectorManager $connectors,
        ActionCatalog $actionCatalog
    ): Response {
        $user = $request->user();

        $connectedProviders = $user->connections()
            ->whereNull('revoked_at')
            ->distinct('provider')
            ->count('provider');

        return Inertia::render('Dashboard', [
            'stats' => [
                'automationsActive' => $user->automations()->where('is_active', true)->count(),
                'automationsTotal' => $user->automations()->count(),
                'connectionsConnected' => $connectedProviders,
                'connectionsTotal' => count($connectors->availableProviders()),
            ],

            'actionProviders' => array_column($actionCatalog->all(), 'provider'),
        ]);
    }
}
