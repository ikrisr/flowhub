<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class McpConnectionController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $request->user()
            ->mcpConnections()
            ->updateOrCreate(
                [
                    'client' => 'claude_desktop',
                ],
                [
                    'is_active' => true,
                ]
            );

        return redirect()
            ->route('connections.index')
            ->with(
                'success',
                'Claude Desktop fue habilitado correctamente.'
            );
    }

    public function destroy(Request $request): RedirectResponse
    {
        $connection = $request->user()
            ->mcpConnections()
            ->where(
                'client',
                'claude_desktop'
            )
            ->first();

        if ($connection) {
            $connection->delete();
        }

        return redirect()
            ->route('connections.index')
            ->with(
                'success',
                'Claude Desktop fue desconectado correctamente.'
            );
    }
}
