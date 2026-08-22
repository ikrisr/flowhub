<?php

return [

    /*
    |--------------------------------------------------------------------------
    | MCP Internal Secret
    |--------------------------------------------------------------------------
    |
    | Credencial privada utilizada únicamente para la comunicación entre
    | el servidor MCP de FlowHub y la aplicación Laravel.
    |
    | Esta clave nunca debe mostrarse en la interfaz del usuario.
    |
    */

    'secret' => env('MCP_INTERNAL_SECRET'),

];
