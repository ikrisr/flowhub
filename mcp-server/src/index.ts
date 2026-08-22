import { McpServer } from '@modelcontextprotocol/server';
import { serveStdio } from '@modelcontextprotocol/server/stdio';
import * as z from 'zod/v4';
import { request as httpRequest } from 'node:http';

type AutomationSummary = {
    id: number;
    name: string;
    description: string | null;
    is_active: boolean;
};

type AutomationsResponse = {
    automations?: AutomationSummary[];
    message?: string;
};

type TriggerResponse = {
    message?: string;
    automation?: string;
    execution_id?: number;
};

/*
|--------------------------------------------------------------------------
| Configuración interna
|--------------------------------------------------------------------------
|
| Estos valores se configuran en el entorno donde se ejecuta el servidor
| MCP. Nunca se muestran en la interfaz de FlowHub.
|
*/

const FLOWHUB_HOST =
    process.env.FLOWHUB_HOST || '127.0.0.1';

const FLOWHUB_PORT =
    Number(process.env.FLOWHUB_PORT || '80');

const FLOWHUB_VIRTUAL_HOST =
    process.env.FLOWHUB_VIRTUAL_HOST || 'flowhub.com';

const MCP_INTERNAL_SECRET =
    process.env.MCP_INTERNAL_SECRET || '';

const FLOWHUB_USER_EMAIL =
    process.env.FLOWHUB_USER_EMAIL || '';

/*
|--------------------------------------------------------------------------
| Solicitudes internas hacia FlowHub
|--------------------------------------------------------------------------
*/

function callFlowHub<T>(
    method: 'GET' | 'POST',
    path: string,
    body?: Record<string, unknown>
): Promise<{
    status: number;
    data: T;
}> {
    return new Promise((resolve, reject) => {
        const jsonBody =
            body !== undefined
                ? JSON.stringify(body)
                : null;

        const headers: Record<string, string | number> = {
            Host: FLOWHUB_VIRTUAL_HOST,
            Accept: 'application/json',

            'X-FlowHub-MCP-Secret':
                MCP_INTERNAL_SECRET,

            'X-FlowHub-MCP-User':
                FLOWHUB_USER_EMAIL,
        };

        if (jsonBody !== null) {
            headers['Content-Type'] =
                'application/json';

            headers['Content-Length'] =
                Buffer.byteLength(jsonBody);
        }

        const request = httpRequest(
            {
                hostname: FLOWHUB_HOST,
                port: FLOWHUB_PORT,
                path,
                method,
                headers,
            },
            (response) => {
                let raw = '';

                response.setEncoding('utf8');

                response.on(
                    'data',
                    (chunk) => {
                        raw += chunk;
                    }
                );

                response.on(
                    'end',
                    () => {
                        try {
                            const data =
                                raw.length > 0
                                    ? JSON.parse(raw)
                                    : {};

                            resolve({
                                status:
                                    response.statusCode ??
                                    500,

                                data,
                            });
                        } catch {
                            reject(
                                new Error(
                                    `FlowHub devolvió una respuesta no válida: ${raw}`
                                )
                            );
                        }
                    }
                );
            }
        );

        request.on('error', reject);

        if (jsonBody !== null) {
            request.write(jsonBody);
        }

        request.end();
    });
}

/*
|--------------------------------------------------------------------------
| Obtener automatizaciones del usuario
|--------------------------------------------------------------------------
*/

async function getAutomations(): Promise<
    AutomationSummary[]
> {
    const result =
        await callFlowHub<AutomationsResponse>(
            'GET',
            '/mcp/automations'
        );

    if (
        result.status < 200 ||
        result.status >= 300
    ) {
        throw new Error(
            result.data.message ??
                `FlowHub rechazó la solicitud. HTTP ${result.status}`
        );
    }

    return result.data.automations ?? [];
}

/*
|--------------------------------------------------------------------------
| Buscar automatización por nombre
|--------------------------------------------------------------------------
*/

async function findAutomation(
    name: string
): Promise<AutomationSummary> {
    const automations =
        await getAutomations();

    const normalizedName =
        name.trim().toLowerCase();

    /*
     * Primero buscamos coincidencia exacta.
     */
    const exactMatch =
        automations.find(
            (automation) =>
                automation.name
                    .trim()
                    .toLowerCase() ===
                normalizedName
        );

    if (exactMatch) {
        return exactMatch;
    }

    /*
     * Si Claude utilizó una versión abreviada del nombre,
     * permitimos una única coincidencia parcial.
     */
    const partialMatches =
        automations.filter(
            (automation) =>
                automation.name
                    .toLowerCase()
                    .includes(
                        normalizedName
                    )
        );

    if (partialMatches.length === 1) {
        return partialMatches[0];
    }

    if (partialMatches.length > 1) {
        throw new Error(
            'Hay varias automatizaciones con nombres parecidos. Indicá un nombre más específico.'
        );
    }

    throw new Error(
        `No se encontró una automatización llamada "${name}".`
    );
}

/*
|--------------------------------------------------------------------------
| Validar configuración del servidor MCP
|--------------------------------------------------------------------------
*/

function configurationError():
    | string
    | null {
    if (!MCP_INTERNAL_SECRET) {
        return 'El servidor MCP no tiene configurada su credencial interna.';
    }

    if (!FLOWHUB_USER_EMAIL) {
        return 'El servidor MCP no tiene configurado el usuario de FlowHub.';
    }

    return null;
}

/*
|--------------------------------------------------------------------------
| Servidor MCP
|--------------------------------------------------------------------------
*/

function createServer(): McpServer {
    const server = new McpServer({
        name: 'flowhub-mcp',
        version: '1.1.0',
    });

    /*
     * Herramienta 1:
     * Claude puede consultar las automatizaciones
     * disponibles sin que el usuario conozca IDs.
     */
    server.registerTool(
        'list_automations',
        {
            title:
                'Ver automatizaciones de FlowHub',

            description:
                'Muestra las automatizaciones que el usuario puede iniciar desde una herramienta externa.',

            inputSchema: z.object({}),
        },
        async () => {
            const error =
                configurationError();

            if (error) {
                return {
                    content: [
                        {
                            type: 'text',
                            text: error,
                        },
                    ],

                    isError: true,
                };
            }

            try {
                const automations =
                    await getAutomations();

                if (
                    automations.length === 0
                ) {
                    return {
                        content: [
                            {
                                type: 'text',

                                text:
                                    'No hay automatizaciones disponibles para iniciar desde una app externa.',
                            },
                        ],
                    };
                }

                const lines =
                    automations.map(
                        (automation) => {
                            const status =
                                automation.is_active
                                    ? 'Activa'
                                    : 'Pausada';

                            const description =
                                automation.description
                                    ? ` — ${automation.description}`
                                    : '';

                            return (
                                `- ${automation.name} ` +
                                `(${status})` +
                                description
                            );
                        }
                    );

                return {
                    content: [
                        {
                            type: 'text',

                            text:
                                'Automatizaciones disponibles en FlowHub:\n\n' +
                                lines.join('\n'),
                        },
                    ],
                };
            } catch (error) {
                return {
                    content: [
                        {
                            type: 'text',

                            text:
                                error instanceof Error
                                    ? error.message
                                    : 'No se pudieron consultar las automatizaciones.',
                        },
                    ],

                    isError: true,
                };
            }
        }
    );

    /*
     * Herramienta 2:
     * El usuario proporciona únicamente el nombre.
     *
     * El servidor MCP busca internamente el ID y
     * realiza la activación.
     */
    server.registerTool(
        'trigger_automation',
        {
            title:
                'Activar automatización de FlowHub',

            description:
                'Inicia una automatización de FlowHub por su nombre y puede enviar datos para sus filtros y acciones.',

            inputSchema: z.object({
                automation: z
                    .string()
                    .min(1)
                    .describe(
                        'Nombre de la automatización de FlowHub'
                    ),

                payload: z
                    .record(
                        z.string(),
                        z.unknown()
                    )
                    .default({})
                    .describe(
                        'Información que se enviará a la automatización'
                    ),
            }),
        },

        async ({
            automation,
            payload,
        }) => {
            const error =
                configurationError();

            if (error) {
                return {
                    content: [
                        {
                            type: 'text',
                            text: error,
                        },
                    ],

                    isError: true,
                };
            }

            try {
                /*
                 * El ID se obtiene internamente.
                 * El usuario nunca lo necesita.
                 */
                const selectedAutomation =
                    await findAutomation(
                        automation
                    );

                if (
                    !selectedAutomation.is_active
                ) {
                    return {
                        content: [
                            {
                                type: 'text',

                                text:
                                    `La automatización "${selectedAutomation.name}" está pausada en FlowHub.`,
                            },
                        ],

                        isError: true,
                    };
                }

                const result =
                    await callFlowHub<TriggerResponse>(
                        'POST',
                        '/mcp/trigger',
                        {
                            automation_id:
                                selectedAutomation.id,

                            payload,
                        }
                    );

                if (
                    result.status < 200 ||
                    result.status >= 300
                ) {
                    return {
                        content: [
                            {
                                type: 'text',

                                text:
                                    result.data.message ??
                                    `FlowHub rechazó la solicitud. HTTP ${result.status}`,
                            },
                        ],

                        isError: true,
                    };
                }

                /*
                 * Si los filtros no se cumplen,
                 * FlowHub responde correctamente,
                 * pero no crea una ejecución.
                 */
                if (
                    !result.data.execution_id
                ) {
                    return {
                        content: [
                            {
                                type: 'text',

                                text:
                                    result.data.message ??
                                    'FlowHub recibió la activación.',
                            },
                        ],
                    };
                }

                return {
                    content: [
                        {
                            type: 'text',

                            text:
                                `La automatización "${selectedAutomation.name}" se inició correctamente. ` +
                                `Ejecución #${result.data.execution_id}.`,
                        },
                    ],
                };
            } catch (error) {
                return {
                    content: [
                        {
                            type: 'text',

                            text:
                                error instanceof Error
                                    ? error.message
                                    : 'Error desconocido al conectar con FlowHub.',
                        },
                    ],

                    isError: true,
                };
            }
        }
    );

    return server;
}

void serveStdio(createServer);

console.error(
    'FlowHub MCP Server ejecutándose por stdio'
);
