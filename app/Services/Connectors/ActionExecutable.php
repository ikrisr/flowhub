<?php

namespace App\Services\Connectors;

use App\Models\Connection;

/**
 * Implementada opcionalmente por conectores que soportan ejecutar acciones
 * (no todo conector tiene por que ofrecer acciones; p.ej. LinkedInConnector
 * es solo de identidad/conexion). El motor de ejecucion (Job consumidor)
 * usara execute() para correr cada Action en orden.
 */
interface ActionExecutable
{
    /**
     * Catalogo de tipos de accion que ofrece este proveedor, con el esquema
     * de campos de config que espera cada uno (para armar el formulario).
     *
     * @return array<int, array{
     *     type: string,
     *     label: string,
     *     description: string,
     *     fields: array<int, array{name: string, label: string, type: string, required: bool}>,
     * }>
     */
    public function actionTypes(): array;

    /**
     * Ejecuta una accion contra la API del proveedor.
     *
     * @param  string  $type  uno de los "type" devueltos por actionTypes()
     * @param  array<string, mixed>  $config  config guardada en Action::config
     * @param  array<string, mixed>  $input  datos del disparador, ya interpolados en $config
     * @return array{success: bool, output?: mixed}
     */
    public function execute(string $type, array $config, array $input, Connection $connection): array;
}
