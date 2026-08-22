import { McpServer } from '@modelcontextprotocol/server';
import { serveStdio } from '@modelcontextprotocol/server/stdio';
import * as z from 'zod/v4';
import { request as httpRequest } from 'node:http';

type FlowHubResponse = {
    message?: string;
    execution_id?: number;
};

function callFlowHub(
    token: string,
    payload: Record<string, unknown>
): Promise<{
    status: number;
    data: FlowHubResponse;
}> {
    return new Promise((resolve, reject) => {
        const body = JSON.stringify({
            payload,
        });

        const request = httpRequest(
            {
                hostname: '127.0.0.1',
                port: 80,
                path: `/mcp/trigger/${encodeURIComponent(token)}`,
                method: 'POST',

                /*
                 * Necesario porque FlowHub funciona mediante
                 * VirtualHost de Apache.
                 */
                headers: {
                    Host: 'flowhub.com',
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'Content-Length': Buffer.byteLength(body),
                },
            },
            (response) => {
                let raw = '';

                response.setEncoding('utf8');

                response.on('data', (chunk) => {
                    raw += chunk;
                });

                response.on('end', () => {
                    try {
                        const data =
                            raw.length > 0
                                ? JSON.parse(raw)
                                : {};

                        resolve({
                            status:
                                response.statusCode ?? 500,

                            data,
                        });
                    } catch {
                        reject(
                            new Error(
                                `FlowHub devolvió una respuesta no válida: ${raw}`
                            )
                        );
                    }
                });
            }
        );

        request.on('error', reject);

        request.write(body);
        request.end();
    });
}

function createServer(): McpServer {
    const server = new McpServer({
        name: 'flowhub-mcp',
        version: '1.0.0',
    });

    server.registerTool(
        'trigger_automation',
        {
            title: 'Activar automatización de FlowHub',

            description:
                'Inicia una automatización de FlowHub mediante su token MCP y envía un payload de datos.',

            inputSchema: z.object({
                token: z
                    .string()
                    .min(1)
                    .describe(
                        'Token MCP generado por FlowHub para la automatización'
                    ),

                payload: z
                    .record(
                        z.string(),
                        z.unknown()
                    )
                    .default({})
                    .describe(
                        'Datos que se enviarán a la automatización'
                    ),
            }),
        },

        async ({ token, payload }) => {
            try {
                const result =
                    await callFlowHub(
                        token,
                        payload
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
                                    `FlowHub rechazó la solicitud. ` +
                                    `HTTP ${result.status}: ` +
                                    JSON.stringify(result.data),
                            },
                        ],
                        isError: true,
                    };
                }

                return {
                    content: [
                        {
                            type: 'text',
                            text:
                                `Automatización iniciada correctamente. ` +
                                `Execution ID: ` +
                                `${result.data.execution_id}`,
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
