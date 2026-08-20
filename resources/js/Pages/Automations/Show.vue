<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    automation: {
        type: Object,
        required: true,
    },

    actionCatalog: {
        type: Array,
        required: true,
    },

    webhookBaseUrl: {
        type: String,
        required: true,
    },
});

const expandedExecutions = ref([]);

const copiedField = ref(null);

/*
 * navigator.clipboard solo existe en contextos seguros
 * (HTTPS o localhost). FlowHub corre en http://flowhub.com
 * en desarrollo, así que hace falta un respaldo que
 * funcione también por HTTP plano.
 */
const copyWithFallback = (text) => {
    const textarea = document.createElement('textarea');

    textarea.value = text;
    textarea.style.position = 'fixed';
    textarea.style.opacity = '0';

    document.body.appendChild(textarea);
    textarea.focus();
    textarea.select();

    document.execCommand('copy');

    document.body.removeChild(textarea);
};

const copyToClipboard = async (text, field) => {
    try {
        if (navigator.clipboard) {
            await navigator.clipboard.writeText(text);
        } else {
            copyWithFallback(text);
        }
    } catch {
        copyWithFallback(text);
    }

    copiedField.value = field;

    setTimeout(() => {
        if (copiedField.value === field) {
            copiedField.value = null;
        }
    }, 2000);
};

const providerLabels = {
    github: 'GitHub',
    discord: 'Discord',
    linkedin: 'LinkedIn',
    slack: 'Slack',
    gmail: 'Gmail',
    google_calendar: 'Google Calendar',
};

const operatorLabels = {
    equals: 'es igual a',
    not_equals: 'no es igual a',
    contains: 'contiene',
    not_contains: 'no contiene',
    starts_with: 'empieza con',
    ends_with: 'termina con',
    greater_than: 'es mayor que',
    greater_than_or_equal: 'es mayor o igual que',
    less_than: 'es menor que',
    less_than_or_equal: 'es menor o igual que',
    matches_regex: 'coincide con la expresión regular',
};

const conditionFieldLabels = {
    'issue.title': 'Título del issue',
    'issue.body': 'Descripción del issue',
    'sender.login': 'Usuario que abrió el issue',
    'repository.full_name': 'Repositorio',
};

const statusLabels = {
    pending: 'Pendiente',
    running: 'En ejecución',
    success: 'Exitosa',
    failed: 'Fallida',
    skipped: 'Omitida',
};

const statusClasses = {
    pending: 'bg-yellow-100 text-yellow-700',
    running: 'bg-blue-100 text-blue-700',
    success: 'bg-green-100 text-green-700',
    failed: 'bg-red-100 text-red-700',
    skipped: 'bg-gray-100 text-gray-600',
};

const providerLabel = (provider) =>
    providerLabels[provider] ?? provider;

const operatorLabel = (operator) =>
    operatorLabels[operator] ?? operator;

const conditionFieldLabel = (field) =>
    conditionFieldLabels[field] ?? field;

const statusLabel = (status) =>
    statusLabels[status] ?? status;

const statusClass = (status) =>
    statusClasses[status] ?? 'bg-gray-100 text-gray-600';

const actionDefinition = (provider, type) =>
    props.actionCatalog
        .find((group) => group.provider === provider)
        ?.actions?.find((action) => action.type === type);

const actionLabel = (provider, type) =>
    actionDefinition(provider, type)?.label ?? type;

const actionFieldLabel = (provider, type, key) =>
    actionDefinition(provider, type)?.fields
        ?.find((field) => field.name === key)?.label ?? key;

const toggleExecution = (id) => {
    if (expandedExecutions.value.includes(id)) {
        expandedExecutions.value =
            expandedExecutions.value.filter(
                (executionId) => executionId !== id
            );

        return;
    }

    expandedExecutions.value.push(id);
};

const isExpanded = (id) =>
    expandedExecutions.value.includes(id);

const formatDate = (value) => {
    if (!value) {
        return '—';
    }

    return new Intl.DateTimeFormat('es-CR', {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(value));
};

const formatJson = (value) => {
    if (
        value === null ||
        value === undefined
    ) {
        return '—';
    }

    if (
        typeof value === 'object' &&
        Object.keys(value).length === 0
    ) {
        return '—';
    }

    return JSON.stringify(value, null, 2);
};
</script>

<template>
    <Head :title="automation.name" />

    <AuthenticatedLayout>
        <template #header>
            <h2
                class="text-3xl font-semibold leading-tight text-[#581C87]"
            >
                Detalle de automatización
            </h2>
        </template>

        <div class="pb-12 pt-4">
            <div
                class="mx-auto max-w-7xl sm:px-6 lg:px-8"
            >
                <div
                    class="overflow-hidden bg-white p-6 shadow-sm sm:rounded-lg"
                >
                    <div
                        class="mb-6 flex items-start justify-between"
                    >
                        <div>
                            <h3
                                class="text-lg font-semibold text-gray-900"
                            >
                                {{ automation.name }}
                            </h3>

                            <p class="mt-1 text-gray-600">
                                {{
                                    automation.description ||
                                    'Sin descripción'
                                }}
                            </p>
                        </div>

                        <span
                            class="rounded-full px-3 py-1 text-sm font-semibold"
                            :class="
                                automation.is_active
                                    ? 'bg-green-100 text-green-700'
                                    : 'bg-gray-100 text-gray-600'
                            "
                        >
                            {{
                                automation.is_active
                                    ? 'Activa'
                                    : 'Inactiva'
                            }}
                        </span>
                    </div>

                    <!-- DISPARADOR -->
                    <div class="border-t py-5">
                        <h4
                            class="font-semibold text-[#581C87]"
                        >
                            Disparador
                        </h4>

                        <p
                            class="mt-2 text-sm text-gray-600"
                        >
                            Tipo:
                            <strong>
                                {{ automation.trigger?.type }}
                            </strong>
                        </p>

                        <p
                            v-if="
                                automation.trigger?.provider
                            "
                            class="mt-1 text-sm text-gray-600"
                        >
                            Proveedor:
                            <strong>
                                {{
                                    providerLabel(
                                        automation.trigger
                                            .provider
                                    )
                                }}
                            </strong>
                        </p>

                        <div
                            v-if="
                                automation.trigger?.type ===
                                'schedule'
                            "
                            class="mt-3 rounded-md bg-gray-50 p-4"
                        >
                            <p
                                class="text-sm text-gray-700"
                            >
                                Frecuencia:
                                <strong>
                                    {{
                                        automation.trigger
                                            .config?.frequency
                                    }}
                                </strong>
                            </p>

                            <p
                                v-if="
                                    automation.trigger
                                        .config?.time
                                "
                                class="mt-1 text-sm text-gray-700"
                            >
                                Hora:
                                <strong>
                                    {{
                                        automation.trigger
                                            .config.time
                                    }}
                                </strong>
                            </p>
                        </div>

                        <div
                            v-if="
                                automation.trigger?.type ===
                                'webhook'
                            "
                            class="mt-3 rounded-md bg-gray-50 p-4"
                        >
                            <p
                                class="text-sm font-medium text-gray-700"
                            >
                                URL del webhook
                            </p>

                            <div
                                class="mt-2 flex items-start gap-2"
                            >
                                <code
                                    class="block flex-1 break-all rounded bg-white p-3 text-sm text-gray-700"
                                >
                                    {{ webhookBaseUrl }}/webhook/{{
                                        automation.trigger.provider
                                    }}/{{
                                        automation.trigger
                                            .webhook_token
                                    }}
                                </code>

                                <button
                                    type="button"
                                    class="mt-1 shrink-0 rounded-md border border-gray-300 p-2 text-gray-500 hover:bg-gray-100 hover:text-gray-700"
                                    title="Copiar URL"
                                    @click="
                                        copyToClipboard(
                                            `${webhookBaseUrl}/webhook/${automation.trigger.provider}/${automation.trigger.webhook_token}`,
                                            'url'
                                        )
                                    "
                                >
                                    <svg
                                        xmlns="http://www.w3.org/2000/svg"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                        stroke-width="1.5"
                                        stroke="currentColor"
                                        class="h-4 w-4"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            d="M15.666 3.888A2.25 2.25 0 0013.5 2.25h-3c-1.03 0-1.9.693-2.166 1.638m7.332 0c.055.194.084.4.084.612v0a.75.75 0 01-.75.75H9a.75.75 0 01-.75-.75v0c0-.212.03-.418.084-.612m7.332 0c.646.049 1.288.11 1.927.184 1.1.128 1.907 1.077 1.907 2.185V19.5a2.25 2.25 0 01-2.25 2.25H6.75A2.25 2.25 0 014.5 19.5V6.257c0-1.108.806-2.057 1.907-2.185a48.208 48.208 0 011.927-.184"
                                        />
                                    </svg>
                                </button>
                            </div>

                            <p
                                v-if="copiedField === 'url'"
                                class="mt-1 text-xs font-medium text-green-600"
                            >
                                Copiado.
                            </p>

                            <p
                                class="mt-2 text-xs text-gray-500"
                            >
                                Usá esta URL para
                                configurar el webhook en el
                                proveedor.
                            </p>

                            <p
                                v-if="
                                    automation.trigger.config
                                        ?.webhook_secret
                                "
                                class="mt-4 text-sm font-medium text-gray-700"
                            >
                                Secret
                            </p>

                            <div
                                v-if="
                                    automation.trigger.config
                                        ?.webhook_secret
                                "
                                class="mt-2 flex items-start gap-2"
                            >
                                <code
                                    class="block flex-1 break-all rounded bg-white p-3 text-sm text-gray-700"
                                >
                                    {{
                                        automation.trigger.config
                                            .webhook_secret
                                    }}
                                </code>

                                <button
                                    type="button"
                                    class="mt-1 shrink-0 rounded-md border border-gray-300 p-2 text-gray-500 hover:bg-gray-100 hover:text-gray-700"
                                    title="Copiar Secret"
                                    @click="
                                        copyToClipboard(
                                            automation.trigger
                                                .config
                                                .webhook_secret,
                                            'secret'
                                        )
                                    "
                                >
                                    <svg
                                        xmlns="http://www.w3.org/2000/svg"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                        stroke-width="1.5"
                                        stroke="currentColor"
                                        class="h-4 w-4"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            d="M15.666 3.888A2.25 2.25 0 0013.5 2.25h-3c-1.03 0-1.9.693-2.166 1.638m7.332 0c.055.194.084.4.084.612v0a.75.75 0 01-.75.75H9a.75.75 0 01-.75-.75v0c0-.212.03-.418.084-.612m7.332 0c.646.049 1.288.11 1.927.184 1.1.128 1.907 1.077 1.907 2.185V19.5a2.25 2.25 0 01-2.25 2.25H6.75A2.25 2.25 0 014.5 19.5V6.257c0-1.108.806-2.057 1.907-2.185a48.208 48.208 0 011.927-.184"
                                        />
                                    </svg>
                                </button>
                            </div>

                            <p
                                v-if="copiedField === 'secret'"
                                class="mt-1 text-xs font-medium text-green-600"
                            >
                                Copiado.
                            </p>

                            <p
                                v-if="
                                    automation.trigger.config
                                        ?.webhook_secret
                                "
                                class="mt-2 text-xs text-gray-500"
                            >
                                Pegá este valor en el campo
                                "Secret" del webhook en el
                                proveedor — sin esto, la firma
                                de los eventos no se va a poder
                                verificar.
                            </p>
                        </div>
                    </div>

                    <!-- CONDICIONES -->
                    <div class="border-t py-5">
                        <h4
                            class="font-semibold text-[#581C87]"
                        >
                            Condiciones
                        </h4>

                        <p
                            v-if="
                                automation.conditions
                                    .length === 0
                            "
                            class="mt-2 text-sm text-gray-600"
                        >
                            Sin condiciones — la
                            automatización continúa
                            siempre.
                        </p>

                        <ul
                            v-else
                            class="mt-3 space-y-2"
                        >
                            <template
                                v-for="(condition, index) in automation.conditions"
                                :key="condition.id"
                            >
                                <li
                                    v-if="index > 0"
                                    class="text-center text-xs font-semibold uppercase tracking-wide text-gray-400"
                                >
                                    {{ condition.logic === 'or' ? 'O' : 'Y' }}
                                </li>

                            <li
                                class="rounded-md bg-gray-50 p-3 text-sm text-gray-700"
                            >
                                <span
                                    class="font-medium text-gray-900"
                                >
                                    {{
                                        conditionFieldLabel(
                                            condition.field
                                        )
                                    }}
                                </span>

                                {{
                                    operatorLabel(
                                        condition.operator
                                    )
                                }}

                                <span
                                    class="rounded bg-white px-1.5 py-0.5 font-medium text-[#581C87]"
                                >
                                    {{ condition.value }}
                                </span>
                            </li>
                            </template>
                        </ul>
                    </div>

                    <!-- ACCIONES -->
                    <div class="border-t py-5">
                        <h4
                            class="font-semibold text-[#581C87]"
                        >
                            Acciones
                        </h4>

                        <p
                            v-if="
                                automation.actions.length ===
                                0
                            "
                            class="mt-2 text-sm text-gray-600"
                        >
                            Sin acciones configuradas.
                        </p>

                        <ol
                            v-else
                            class="mt-3 space-y-3"
                        >
                            <li
                                v-for="(
                                    action, index
                                ) in automation.actions"
                                :key="action.id"
                                class="rounded-md bg-gray-50 p-4"
                            >
                                <p
                                    class="text-sm font-semibold text-gray-900"
                                >
                                    {{ index + 1 }}.
                                    {{
                                        providerLabel(
                                            action.provider
                                        )
                                    }}
                                    ·
                                    {{
                                        actionLabel(
                                            action.provider,
                                            action.type
                                        )
                                    }}
                                </p>

                                <dl
                                    class="mt-2 space-y-1 border-t border-gray-200 pt-2 text-sm"
                                >
                                    <div
                                        v-for="(
                                            value, key
                                        ) in action.config"
                                        :key="key"
                                        class="flex gap-1.5"
                                    >
                                        <dt
                                            class="shrink-0 text-gray-500"
                                        >
                                            {{
                                                actionFieldLabel(
                                                    action.provider,
                                                    action.type,
                                                    key
                                                )
                                            }}:
                                        </dt>

                                        <dd
                                            class="text-gray-700"
                                        >
                                            {{ value }}
                                        </dd>
                                    </div>
                                </dl>
                            </li>
                        </ol>
                    </div>

                    <!-- HISTORIAL -->
                    <div class="border-t py-5">
                        <div
                            class="flex items-center justify-between"
                        >
                            <div>
                                <h4
                                    class="font-semibold text-[#581C87]"
                                >
                                    Historial de ejecuciones
                                </h4>

                                <p
                                    class="mt-1 text-sm text-gray-500"
                                >
                                    Resultado de cada vez que
                                    FlowHub intentó ejecutar esta
                                    automatización.
                                </p>
                            </div>

                            <span
                                class="rounded-full bg-purple-50 px-3 py-1 text-xs font-semibold text-[#581C87]"
                            >
                                {{
                                    automation.executions?.length ?? 0
                                }}
                                {{
                                    automation.executions?.length === 1
                                        ? 'ejecución'
                                        : 'ejecuciones'
                                }}
                            </span>
                        </div>

                        <p
                            v-if="
                                !automation.executions?.length
                            "
                            class="mt-4 rounded-md bg-gray-50 p-4 text-sm text-gray-600"
                        >
                            Esta automatización todavía no
                            tiene ejecuciones registradas.
                        </p>

                        <div
                            v-else
                            class="mt-4 space-y-3"
                        >
                            <div
                                v-for="execution in automation.executions"
                                :key="execution.id"
                                class="overflow-hidden rounded-lg border border-gray-200"
                            >
                                <button
                                    type="button"
                                    class="flex w-full items-center justify-between gap-4 p-4 text-left hover:bg-gray-50"
                                    @click="
                                        toggleExecution(
                                            execution.id
                                        )
                                    "
                                >
                                    <div>
                                        <div
                                            class="flex flex-wrap items-center gap-2"
                                        >
                                            <span
                                                class="font-semibold text-gray-900"
                                            >
                                                Ejecución #{{
                                                    execution.id
                                                }}
                                            </span>

                                            <span
                                                class="rounded-full px-2.5 py-1 text-xs font-semibold"
                                                :class="
                                                    statusClass(
                                                        execution.status
                                                    )
                                                "
                                            >
                                                {{
                                                    statusLabel(
                                                        execution.status
                                                    )
                                                }}
                                            </span>
                                        </div>

                                        <p
                                            class="mt-1 text-xs text-gray-500"
                                        >
                                            Creada:
                                            {{
                                                formatDate(
                                                    execution.created_at
                                                )
                                            }}
                                        </p>
                                    </div>

                                    <span
                                        class="text-sm font-medium text-[#581C87]"
                                    >
                                        {{
                                            isExpanded(
                                                execution.id
                                            )
                                                ? 'Ocultar'
                                                : 'Ver detalle'
                                        }}
                                    </span>
                                </button>

                                <div
                                    v-if="
                                        isExpanded(
                                            execution.id
                                        )
                                    "
                                    class="border-t bg-gray-50 p-4"
                                >
                                    <div
                                        class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3"
                                    >
                                        <div>
                                            <p
                                                class="text-xs font-semibold uppercase tracking-wide text-gray-500"
                                            >
                                                Inicio
                                            </p>

                                            <p
                                                class="mt-1 text-sm text-gray-700"
                                            >
                                                {{
                                                    formatDate(
                                                        execution.started_at
                                                    )
                                                }}
                                            </p>
                                        </div>

                                        <div>
                                            <p
                                                class="text-xs font-semibold uppercase tracking-wide text-gray-500"
                                            >
                                                Finalización
                                            </p>

                                            <p
                                                class="mt-1 text-sm text-gray-700"
                                            >
                                                {{
                                                    formatDate(
                                                        execution.finished_at
                                                    )
                                                }}
                                            </p>
                                        </div>

                                        <div>
                                            <p
                                                class="text-xs font-semibold uppercase tracking-wide text-gray-500"
                                            >
                                                Pasos
                                            </p>

                                            <p
                                                class="mt-1 text-sm text-gray-700"
                                            >
                                                {{
                                                    execution
                                                        .steps
                                                        ?.length ??
                                                    0
                                                }}
                                            </p>
                                        </div>
                                    </div>

                                    <div
                                        v-if="
                                            execution.error
                                        "
                                        class="mt-4 rounded-md border border-red-200 bg-red-50 p-3"
                                    >
                                        <p
                                            class="text-xs font-semibold uppercase tracking-wide text-red-600"
                                        >
                                            Error
                                        </p>

                                        <p
                                            class="mt-1 text-sm text-red-700"
                                        >
                                            {{
                                                execution.error
                                            }}
                                        </p>
                                    </div>

                                    <div class="mt-4">
                                        <p
                                            class="text-sm font-semibold text-gray-800"
                                        >
                                            Entrada recibida
                                        </p>

                                        <pre
                                            class="mt-2 max-h-64 overflow-auto whitespace-pre-wrap rounded-md bg-white p-3 text-xs text-gray-600"
                                        >{{ formatJson(execution.input) }}</pre>
                                    </div>

                                    <div
                                        v-if="
                                            execution.steps
                                                ?.length
                                        "
                                        class="mt-5"
                                    >
                                        <p
                                            class="text-sm font-semibold text-gray-800"
                                        >
                                            Pasos de la ejecución
                                        </p>

                                        <div
                                            class="mt-3 space-y-3"
                                        >
                                            <div
                                                v-for="(
                                                    step,
                                                    index
                                                ) in execution.steps"
                                                :key="step.id"
                                                class="rounded-md border bg-white p-4"
                                            >
                                                <div
                                                    class="flex flex-wrap items-start justify-between gap-2"
                                                >
                                                    <div>
                                                        <p
                                                            class="text-sm font-semibold text-gray-900"
                                                        >
                                                            {{
                                                                index +
                                                                1
                                                            }}.
                                                            {{
                                                                step.action
                                                                    ? providerLabel(
                                                                          step
                                                                              .action
                                                                              .provider
                                                                      )
                                                                    : 'Acción'
                                                            }}

                                                            <template
                                                                v-if="
                                                                    step.action
                                                                "
                                                            >
                                                                ·
                                                                {{
                                                                    actionLabel(
                                                                        step
                                                                            .action
                                                                            .provider,
                                                                        step
                                                                            .action
                                                                            .type
                                                                    )
                                                                }}
                                                            </template>
                                                        </p>

                                                        <p
                                                            class="mt-1 text-xs text-gray-500"
                                                        >
                                                            Intentos:
                                                            {{
                                                                step.attempts ??
                                                                0
                                                            }}
                                                        </p>
                                                    </div>

                                                    <span
                                                        class="rounded-full px-2.5 py-1 text-xs font-semibold"
                                                        :class="
                                                            statusClass(
                                                                step.status
                                                            )
                                                        "
                                                    >
                                                        {{
                                                            statusLabel(
                                                                step.status
                                                            )
                                                        }}
                                                    </span>
                                                </div>

                                                <div
                                                    v-if="
                                                        step.error
                                                    "
                                                    class="mt-3 rounded bg-red-50 p-2 text-sm text-red-700"
                                                >
                                                    {{
                                                        step.error
                                                    }}
                                                </div>

                                                <details
                                                    class="mt-3"
                                                >
                                                    <summary
                                                        class="cursor-pointer text-xs font-semibold text-[#581C87]"
                                                    >
                                                        Ver datos
                                                        técnicos
                                                    </summary>

                                                    <div
                                                        class="mt-3 grid gap-3 lg:grid-cols-2"
                                                    >
                                                        <div>
                                                            <p
                                                                class="text-xs font-semibold text-gray-500"
                                                            >
                                                                Entrada
                                                            </p>

                                                            <pre
                                                                class="mt-1 max-h-48 overflow-auto whitespace-pre-wrap rounded bg-gray-50 p-2 text-xs text-gray-600"
                                                            >{{ formatJson(step.input) }}</pre>
                                                        </div>

                                                        <div>
                                                            <p
                                                                class="text-xs font-semibold text-gray-500"
                                                            >
                                                                Salida
                                                            </p>

                                                            <pre
                                                                class="mt-1 max-h-48 overflow-auto whitespace-pre-wrap rounded bg-gray-50 p-2 text-xs text-gray-600"
                                                            >{{ formatJson(step.output) }}</pre>
                                                        </div>
                                                    </div>
                                                </details>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mt-4">
                                        <p
                                            class="text-sm font-semibold text-gray-800"
                                        >
                                            Salida final
                                        </p>

                                        <pre
                                            class="mt-2 max-h-64 overflow-auto whitespace-pre-wrap rounded-md bg-white p-3 text-xs text-gray-600"
                                        >{{ formatJson(execution.output) }}</pre>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div
                        class="mt-6 flex justify-end gap-3"
                    >
                        <Link
                            href="/automations"
                            class="rounded-md border border-purple-400 px-4 py-2 text-sm font-semibold text-[#581C87] transition-colors duration-200 hover:bg-[#581C87] hover:text-white"
                        >
                            Volver
                        </Link>

                        <Link
                            :href="`/automations/${automation.id}/edit`"
                            class="rounded-md border border-purple-400 bg-[#581C87] px-4 py-2 text-sm font-semibold text-white transition-colors duration-200 hover:bg-white hover:text-[#581C87]"
                        >
                            Editar
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
