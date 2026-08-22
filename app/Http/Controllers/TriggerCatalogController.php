<?php

namespace App\Http\Controllers;

use App\Services\Connectors\ConnectorManager;
use Inertia\Inertia;
use Inertia\Response;

class TriggerCatalogController extends Controller
{
    public function index(ConnectorManager $connectors): Response
    {
        return Inertia::render('Catalog/Triggers', [
            'catalog' => [
                [
                    'type' => 'schedule',
                    'label' => 'Programado',
                    'description' => 'Se activa según una frecuencia u hora que definas (cada hora, todos los días, semanal, o una expresión Cron personalizada).',
                ],
                [
                    'type' => 'webhook',
                    'label' => 'Webhook',
                    'description' => 'Se activa cuando el proveedor externo le avisa a FlowHub que ocurrió un evento, enviando una petición a una URL única generada por automatización.',
                    'providers' => $connectors->availableProviders(),
                ],
                [
                    'type' => 'mcp',
                    'label' => 'Desde una app externa (MCP)',
                    'description' => 'Se activa cuando otra herramienta o asistente compatible con MCP (Model Context Protocol) invoca el token único de la automatización a través del servidor MCP de FlowHub.',
                ],
            ],
        ]);
    }
}
