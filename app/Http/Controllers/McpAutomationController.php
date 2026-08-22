<?php

namespace App\Http\Controllers;

use App\Models\Automation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class McpAutomationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /*
         * Solo nuestro servidor MCP puede consultar
         * este endpoint interno.
         */
        $configuredSecret = (string) config('mcp.secret');

        $receivedSecret = (string) $request->header(
            'X-FlowHub-MCP-Secret'
        );

        if (
            $configuredSecret === '' ||
            $receivedSecret === '' ||
            ! hash_equals(
                $configuredSecret,
                $receivedSecret
            )
        ) {
            return response()->json([
                'message' => 'Solicitud MCP no autorizada.',
            ], 401);
        }

        /*
         * Identifica internamente al usuario conectado.
         */
        $userEmail = (string) $request->header(
            'X-FlowHub-MCP-User'
        );

        if ($userEmail === '') {
            return response()->json([
                'message' =>
                    'No se pudo identificar al usuario de FlowHub.',
            ], 401);
        }

        /*
         * Devuelve únicamente las automatizaciones MCP
         * que pertenecen a ese usuario.
         */
        $automations = Automation::query()
            ->whereHas(
                'user',
                function ($query) use ($userEmail) {
                    $query->where(
                        'email',
                        $userEmail
                    );
                }
            )
            ->whereHas(
                'trigger',
                function ($query) {
                    $query->where(
                        'type',
                        'mcp'
                    );
                }
            )
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'description',
                'is_active',
            ]);

        return response()->json([
            'automations' => $automations,
        ]);
    }
}
