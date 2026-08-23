<?php

namespace App\Http\Controllers;

use App\Models\Automation;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class McpAutomationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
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
                'message' => 'Solicitud no autorizada.',
            ], 401);
        }

        $userEmail = (string) $request->header(
            'X-FlowHub-MCP-User'
        );

        if ($userEmail === '') {
            return response()->json([
                'message' =>
                    'No se pudo identificar la cuenta de FlowHub.',
            ], 401);
        }

        $user = User::query()
            ->where('email', $userEmail)
            ->first();

        if (
            ! $user ||
            ! $user->mcpConnections()
                ->where('client', 'claude_desktop')
                ->where('is_active', true)
                ->exists()
        ) {
            return response()->json([
                'message' =>
                    'Claude Desktop no está conectado a esta cuenta de FlowHub.',
            ], 403);
        }

        $automations = Automation::query()
            ->where('user_id', $user->id)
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
