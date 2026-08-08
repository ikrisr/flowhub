<?php

namespace App\Services\Connectors;

use App\Models\Trigger;
use Illuminate\Http\Request;

/**
 * Implementada opcionalmente por conectores cuyo proveedor firma sus webhooks
 * (p.ej. GitHub firma con HMAC-SHA256 usando el secreto configurado al crear el hook).
 */
interface WebhookVerifiable
{
    public function verifyWebhookSignature(Request $request, Trigger $trigger): bool;
}
