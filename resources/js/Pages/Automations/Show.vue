<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { describeCustomSchedule } from '@/lib/schedulePresets';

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
    not_equals: 'es diferente de',
    contains: 'contiene',
    not_contains: 'no contiene',
    starts_with: 'empieza con',
    ends_with: 'termina con',
    greater_than: 'es mayor que',
    greater_than_or_equal: 'es mayor o igual que',
    less_than: 'es menor que',
    less_than_or_equal: 'es menor o igual que',
    matches_regex: 'coincide con un patrón',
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

const frequencyLabels = {
    hourly: 'Cada hora',
    daily: 'Todos los días',
    custom: 'Horario personalizado',
};

const customScheduleDescription = computed(() =>
    describeCustomSchedule(
        props.automation.trigger?.config?.cron_expression
    )
);

/*
 * Nombre exacto del checkbox de evento que GitHub muestra en su
 * pantalla de "Which events would you like to trigger this webhook?"
 * para cada tipo de evento que soporta GitHubConnector.
 */
const githubWebhookEventLabels = {
    issue_opened: 'Issues',
};

const githubWebhookEventLabel = computed(() =>
    githubWebhookEventLabels[
        props.automation.trigger?.config?.event
    ] ?? 'el evento que configuraste'
);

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

const triggerTitle = computed(() => {
    if (props.automation.trigger?.type === 'webhook') {
        return 'Cuando pase algo en una aplicación';
    }

    if (props.automation.trigger?.type === 'schedule') {
        return 'En un horario programado';
    }

    if (props.automation.trigger?.type === 'mcp') {
        return 'Desde una app externa';
    }

    return 'Sin forma de inicio configurada';
});

const triggerDescription = computed(() => {
    if (props.automation.trigger?.type === 'webhook') {
        return 'FlowHub espera un evento de otra aplicación para iniciar.';
    }

    if (props.automation.trigger?.type === 'schedule') {
        return 'FlowHub se inicia automáticamente según el horario configurado.';
    }

    if (props.automation.trigger?.type === 'mcp') {
        return 'Otra herramienta o asistente conectado puede iniciar esta automatización.';
    }

    return '';
});

const copyWithFallback = (text) => {
    const textarea =
        document.createElement('textarea');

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

const toggleExecution = (id) => {
    if (expandedExecutions.value.includes(id)) {
        expandedExecutions.value =
            expandedExecutions.value.filter(
                (executionId) =>
                    executionId !== id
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
            <div>
                <h2
                    class="text-xl font-semibold leading-tight text-[#581C87]"
                >
                    Detalle de automatización
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Revisá cómo funciona y qué ha pasado en sus ejecuciones.
                </p>
            </div>
        </template>

        <div class="py-10">
            <div
                class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8"
            >
                <!-- ======================================= -->
                <!-- RESUMEN -->
                <!-- ======================================= -->

                <div
                    class="rounded-2xl border border-purple-100 bg-purple-50 p-6"
                >
                    <div
                        class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between"
                    >
                        <div>
                            <p
                                class="text-xs font-semibold uppercase tracking-wide text-[#581C87]"
                            >
                                Automatización
                            </p>

                            <h1
                                class="mt-1 text-2xl font-bold text-gray-900"
                            >
                                {{ automation.name }}
                            </h1>

                            <p
                                class="mt-2 max-w-2xl text-sm text-gray-600"
                            >
                                {{
                                    automation.description ||
                                    'Sin descripción.'
                                }}
                            </p>
                        </div>

                        <span
                            class="w-fit rounded-full px-3 py-1 text-sm font-semibold"
                            :class="
                                automation.is_active
                                    ? 'bg-green-100 text-green-700'
                                    : 'bg-gray-100 text-gray-600'
                            "
                        >
                            {{
                                automation.is_active
                                    ? 'Activa'
                                    : 'Pausada'
                            }}
                        </span>
                    </div>

                    <div
                        class="mt-5 grid gap-3 sm:grid-cols-3"
                    >
                        <div
                            class="rounded-xl border border-purple-100 bg-white p-4"
                        >
                            <p
                                class="text-xs font-semibold uppercase tracking-wide text-gray-400"
                            >
                                Inicio
                            </p>

                            <p
                                class="mt-1 text-sm font-semibold text-gray-800"
                            >
                                {{ triggerTitle }}
                            </p>
                        </div>

                        <div
                            class="rounded-xl border border-purple-100 bg-white p-4"
                        >
                            <p
                                class="text-xs font-semibold uppercase tracking-wide text-gray-400"
                            >
                                Filtros
                            </p>

                            <p
                                class="mt-1 text-sm font-semibold text-gray-800"
                            >
                                {{
                                    automation.conditions.length
                                }}
                                {{
                                    automation.conditions.length === 1
                                        ? 'filtro'
                                        : 'filtros'
                                }}
                            </p>
                        </div>

                        <div
                            class="rounded-xl border border-purple-100 bg-white p-4"
                        >
                            <p
                                class="text-xs font-semibold uppercase tracking-wide text-gray-400"
                            >
                                Acciones
                            </p>

                            <p
                                class="mt-1 text-sm font-semibold text-gray-800"
                            >
                                {{ automation.actions.length }}
                                {{
                                    automation.actions.length === 1
                                        ? 'acción'
                                        : 'acciones'
                                }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- ======================================= -->
                <!-- CÓMO INICIA -->
                <!-- ======================================= -->

                <div
                    class="mt-6 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm"
                >
                    <div class="flex items-start gap-3">
                        <div
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-purple-100 font-semibold text-[#581C87]"
                        >
                            1
                        </div>

                        <div>
                            <h3
                                class="text-lg font-semibold text-gray-900"
                            >
                                Cómo inicia
                            </h3>

                            <p
                                class="mt-1 text-sm text-gray-500"
                            >
                                {{ triggerDescription }}
                            </p>
                        </div>
                    </div>

                    <!-- WEBHOOK -->
                    <div
                        v-if="
                            automation.trigger?.type ===
                            'webhook'
                        "
                        class="mt-5"
                    >
                        <div
                            class="rounded-xl border border-gray-200 bg-gray-50 p-5"
                        >
                            <p
                                class="text-sm font-semibold text-gray-800"
                            >
                                Aplicación
                            </p>

                            <p
                                class="mt-1 text-sm text-gray-600"
                            >
                                {{
                                    providerLabel(
                                        automation.trigger.provider
                                    )
                                }}
                            </p>
                        </div>

                        <!-- INSTRUCCIONES DESTACADAS PARA ACTIVAR EL WEBHOOK -->
                        <div
                            v-if="automation.trigger.provider === 'github'"
                            class="mt-5 rounded-2xl border-2 border-[#581C87] bg-purple-50 p-5 shadow-sm"
                        >
                            <div class="flex items-center gap-3">
                                <span
                                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#581C87] text-lg"
                                >
                                    🔗
                                </span>

                                <div>
                                    <p class="text-base font-bold text-[#581C87]">
                                        Activá el webhook en GitHub
                                    </p>

                                    <p class="text-xs text-gray-600">
                                        FlowHub no va a recibir nada hasta que completes estos
                                        pasos en tu repositorio.
                                    </p>
                                </div>
                            </div>

                            <ol class="mt-5 space-y-4">
                                <li class="flex gap-3">
                                    <span
                                        class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#581C87] text-xs font-bold text-white"
                                    >
                                        1
                                    </span>

                                    <p class="text-sm text-gray-700">
                                        En tu repositorio de GitHub, andá a
                                        <strong>Settings → Webhooks → Add webhook</strong>.
                                    </p>
                                </li>

                                <li class="flex gap-3">
                                    <span
                                        class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#581C87] text-xs font-bold text-white"
                                    >
                                        2
                                    </span>

                                    <div class="flex-1">
                                        <p class="text-sm text-gray-700">
                                            Pegá esto en <strong>Payload URL</strong>:
                                        </p>

                                        <div class="mt-2 flex items-start gap-2">
                                            <code
                                                class="block flex-1 break-all rounded-lg border border-purple-100 bg-white p-3 text-sm text-gray-700"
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
                                                class="shrink-0 rounded-lg border border-[#581C87] bg-white px-3 py-2 text-sm font-semibold text-[#581C87] hover:bg-purple-100"
                                                @click="
                                                    copyToClipboard(
                                                        `${webhookBaseUrl}/webhook/${automation.trigger.provider}/${automation.trigger.webhook_token}`,
                                                        'url'
                                                    )
                                                "
                                            >
                                                Copiar
                                            </button>
                                        </div>

                                        <p
                                            v-if="copiedField === 'url'"
                                            class="mt-1 text-xs font-medium text-green-600"
                                        >
                                            Copiado.
                                        </p>
                                    </div>
                                </li>

                                <li class="flex gap-3">
                                    <span
                                        class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#581C87] text-xs font-bold text-white"
                                    >
                                        3
                                    </span>

                                    <p class="text-sm text-gray-700">
                                        <strong>Content type</strong> tiene que quedar en
                                        <code class="rounded bg-white px-1 py-0.5">application/json</code>
                                        (no el de formulario, o FlowHub no va a poder leer los
                                        datos del issue).
                                    </p>
                                </li>

                                <li
                                    v-if="automation.trigger.config?.webhook_secret"
                                    class="flex gap-3"
                                >
                                    <span
                                        class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#581C87] text-xs font-bold text-white"
                                    >
                                        4
                                    </span>

                                    <div class="flex-1">
                                        <p class="text-sm text-gray-700">
                                            Pegá esto en <strong>Secret</strong>:
                                        </p>

                                        <div class="mt-2 flex items-start gap-2">
                                            <code
                                                class="block flex-1 break-all rounded-lg border border-purple-100 bg-white p-3 text-sm text-gray-700"
                                            >
                                                {{
                                                    automation
                                                        .trigger
                                                        .config
                                                        .webhook_secret
                                                }}
                                            </code>

                                            <button
                                                type="button"
                                                class="shrink-0 rounded-lg border border-[#581C87] bg-white px-3 py-2 text-sm font-semibold text-[#581C87] hover:bg-purple-100"
                                                @click="
                                                    copyToClipboard(
                                                        automation
                                                            .trigger
                                                            .config
                                                            .webhook_secret,
                                                        'secret'
                                                    )
                                                "
                                            >
                                                Copiar
                                            </button>
                                        </div>

                                        <p
                                            v-if="copiedField === 'secret'"
                                            class="mt-1 text-xs font-medium text-green-600"
                                        >
                                            Copiado.
                                        </p>

                                        <p class="mt-1 text-xs text-gray-500">
                                            Esta clave permite que FlowHub compruebe que el
                                            evento realmente viene de la aplicación configurada.
                                        </p>
                                    </div>
                                </li>

                                <li class="flex gap-3">
                                    <span
                                        class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#581C87] text-xs font-bold text-white"
                                    >
                                        5
                                    </span>

                                    <p class="text-sm text-gray-700">
                                        En "Which events would you like to trigger this
                                        webhook?", elegí <strong>Let me select individual
                                        events</strong> y marcá solamente
                                        <strong>{{ githubWebhookEventLabel }}</strong>.
                                    </p>
                                </li>

                                <li class="flex gap-3">
                                    <span
                                        class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#581C87] text-xs font-bold text-white"
                                    >
                                        6
                                    </span>

                                    <p class="text-sm text-gray-700">
                                        Dejá tildado <strong>Active</strong> y guardá con
                                        <strong>Add webhook</strong>.
                                    </p>
                                </li>
                            </ol>
                        </div>

                        <!-- FALLBACK GENÉRICO PARA PROVEEDORES SIN INSTRUCCIONES A MEDIDA -->
                        <div
                            v-else
                            class="mt-5 rounded-xl border border-gray-200 bg-gray-50 p-5"
                        >
                            <details>
                                <summary
                                    class="cursor-pointer text-sm font-semibold text-[#581C87]"
                                >
                                    Ver datos para conectar la aplicación
                                </summary>

                                <div
                                    class="mt-4 border-t border-gray-200 pt-4"
                                >
                                    <p
                                        class="text-sm font-medium text-gray-700"
                                    >
                                        Dirección de conexión
                                        <span class="font-normal text-gray-400">(Payload URL)</span>
                                    </p>

                                    <div
                                        class="mt-2 flex items-start gap-2"
                                    >
                                        <code
                                            class="block flex-1 break-all rounded-lg bg-white p-3 text-sm text-gray-700"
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
                                            class="shrink-0 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-50"
                                            @click="
                                                copyToClipboard(
                                                    `${webhookBaseUrl}/webhook/${automation.trigger.provider}/${automation.trigger.webhook_token}`,
                                                    'url'
                                                )
                                            "
                                        >
                                            Copiar
                                        </button>
                                    </div>

                                    <p
                                        v-if="
                                            copiedField ===
                                            'url'
                                        "
                                        class="mt-1 text-xs font-medium text-green-600"
                                    >
                                        Copiado.
                                    </p>

                                    <template
                                        v-if="
                                            automation.trigger.config
                                                ?.webhook_secret
                                        "
                                    >
                                        <p
                                            class="mt-5 text-sm font-medium text-gray-700"
                                        >
                                            Clave de seguridad
                                            <span class="font-normal text-gray-400">(Secret)</span>
                                        </p>

                                        <div
                                            class="mt-2 flex items-start gap-2"
                                        >
                                            <code
                                                class="block flex-1 break-all rounded-lg bg-white p-3 text-sm text-gray-700"
                                            >
                                                {{
                                                    automation
                                                        .trigger
                                                        .config
                                                        .webhook_secret
                                                }}
                                            </code>

                                            <button
                                                type="button"
                                                class="shrink-0 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-50"
                                                @click="
                                                    copyToClipboard(
                                                        automation
                                                            .trigger
                                                            .config
                                                            .webhook_secret,
                                                        'secret'
                                                    )
                                                "
                                            >
                                                Copiar
                                            </button>
                                        </div>

                                        <p
                                            v-if="
                                                copiedField ===
                                                'secret'
                                            "
                                            class="mt-1 text-xs font-medium text-green-600"
                                        >
                                            Copiado.
                                        </p>

                                        <p
                                            class="mt-2 text-xs text-gray-500"
                                        >
                                            Esta clave permite que FlowHub
                                            compruebe que el evento realmente
                                            viene de la aplicación configurada.
                                        </p>
                                    </template>
                                </div>
                            </details>
                        </div>
                    </div>

                    <!-- HORARIO -->
                    <div
                        v-if="
                            automation.trigger?.type ===
                            'schedule'
                        "
                        class="mt-5 rounded-xl border border-gray-200 bg-gray-50 p-5"
                    >
                        <p
                            class="text-sm font-semibold text-gray-800"
                        >
                            {{
                                frequencyLabels[
                                    automation.trigger
                                        .config?.frequency
                                ] ??
                                automation.trigger
                                    .config?.frequency
                            }}
                        </p>

                        <p
                            v-if="
                                automation.trigger.config
                                    ?.time
                            "
                            class="mt-1 text-sm text-gray-600"
                        >
                            Hora:
                            <strong>
                                {{
                                    automation.trigger
                                        .config.time
                                }}
                            </strong>
                        </p>

                        <p
                            v-if="customScheduleDescription"
                            class="mt-2 text-sm text-gray-600"
                        >
                            Se ejecutará
                            <strong>{{ customScheduleDescription }}</strong>.
                        </p>
                    </div>

                    <!-- MCP -->
                    <div
                        v-if="automation.trigger?.type === 'mcp'"
                        class="mt-5 flex flex-col gap-3 rounded-xl border border-gray-200 bg-gray-50 p-4 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div>
                            <p class="font-semibold text-gray-800">
                                Aplicación externa
                            </p>

                           <p class="mt-1 text-sm text-gray-500">
                                Puede iniciarse desde Claude Desktop u otra aplicación conectada.
                            </p>
                        </div>

                        <Link
                            :href="route('connections.index')"
                            class="shrink-0 rounded-lg border border-gray-300 bg-white px-4 py-2 text-center text-sm font-semibold text-[#581C87] transition hover:bg-gray-100"
                        >
                            Administrar conexiones

                         </Link>
                        </div>
                    </div>

                <!-- ======================================= -->
                <!-- FILTROS -->
                <!-- ======================================= -->

                <div
                    class="mt-6 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm"
                >
                    <div class="flex items-start gap-3">
                        <div
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-purple-100 font-semibold text-[#581C87]"
                        >
                            2
                        </div>

                        <div>
                            <h3
                                class="text-lg font-semibold text-gray-900"
                            >
                                Filtros
                            </h3>

                            <p
                                class="mt-1 text-sm text-gray-500"
                            >
                                Definen cuándo FlowHub debe continuar
                                con las acciones.
                            </p>
                        </div>
                    </div>

                    <div
                        v-if="
                            automation.conditions.length ===
                            0
                        "
                        class="mt-5 rounded-xl border border-gray-200 bg-gray-50 p-5"
                    >
                        <div class="flex items-start gap-3">
                            <div
                                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-green-100 text-sm font-semibold text-green-700"
                            >
                                ✓
                            </div>

                            <div>
                                <p
                                    class="font-medium text-gray-800"
                                >
                                    Sin filtros
                                </p>

                                <p
                                    class="mt-1 text-sm text-gray-600"
                                >
                                    Cuando esta automatización se active,
                                    continuará directamente con las acciones.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div
                        v-else
                        class="mt-5 space-y-3"
                    >
                        <template
                            v-for="(
                                condition, index
                            ) in automation.conditions"
                            :key="condition.id"
                        >
                            <div
                                v-if="index > 0"
                                class="flex items-center gap-3"
                            >
                                <div
                                    class="h-px flex-1 bg-gray-200"
                                ></div>

                                <span
                                    class="rounded-full bg-purple-50 px-3 py-1 text-xs font-semibold text-[#581C87]"
                                >
                                    {{
                                        automation.conditions[
                                            index - 1
                                        ].logic === 'or'
                                            ? 'O también'
                                            : 'Y además'
                                    }}
                                </span>

                                <div
                                    class="h-px flex-1 bg-gray-200"
                                ></div>
                            </div>

                            <div
                                class="rounded-xl border border-gray-200 bg-gray-50 p-4"
                            >
                                <p
                                    class="text-sm text-gray-700"
                                >
                                    <span
                                        class="font-semibold text-gray-900"
                                    >
                                        {{
                                            conditionFieldLabel(
                                                condition.field
                                            )
                                        }}
                                    </span>

                                    {{ ' ' }}

                                    {{
                                        operatorLabel(
                                            condition.operator
                                        )
                                    }}

                                    {{ ' ' }}

                                    <span
                                        class="rounded bg-white px-2 py-1 font-semibold text-[#581C87]"
                                    >
                                        {{
                                            condition.value
                                        }}
                                    </span>
                                </p>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- ======================================= -->
                <!-- ACCIONES -->
                <!-- ======================================= -->

                <div
                    class="mt-6 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm"
                >
                    <div class="flex items-start gap-3">
                        <div
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-purple-100 font-semibold text-[#581C87]"
                        >
                            3
                        </div>

                        <div>
                            <h3
                                class="text-lg font-semibold text-gray-900"
                            >
                                Qué hará FlowHub
                            </h3>

                            <p
                                class="mt-1 text-sm text-gray-500"
                            >
                                Las acciones se realizan en este orden.
                            </p>
                        </div>
                    </div>

                    <p
                        v-if="
                            automation.actions.length === 0
                        "
                        class="mt-5 rounded-xl bg-gray-50 p-4 text-sm text-gray-600"
                    >
                        No hay acciones configuradas.
                    </p>

                    <div
                        v-else
                        class="mt-5 space-y-4"
                    >
                        <div
                            v-for="(
                                action, index
                            ) in automation.actions"
                            :key="action.id"
                            class="rounded-xl border border-gray-200 bg-gray-50 p-5"
                        >
                            <div
                                class="flex items-center gap-3"
                            >
                                <div
                                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-white text-sm font-semibold text-[#581C87]"
                                >
                                    {{ index + 1 }}
                                </div>

                                <div>
                                    <p
                                        class="font-semibold text-gray-900"
                                    >
                                        {{
                                            providerLabel(
                                                action.provider
                                            )
                                        }}
                                    </p>

                                    <p
                                        class="text-sm text-gray-600"
                                    >
                                        {{
                                            actionLabel(
                                                action.provider,
                                                action.type
                                            )
                                        }}
                                    </p>
                                </div>
                            </div>

                            <dl
                                v-if="
                                    Object.keys(
                                        action.config ?? {}
                                    ).length
                                "
                                class="mt-4 space-y-2 border-t border-gray-200 pt-4"
                            >
                                <div
                                    v-for="(
                                        value, key
                                    ) in action.config"
                                    :key="key"
                                    class="grid gap-1 text-sm sm:grid-cols-[180px_1fr]"
                                >
                                    <dt
                                        class="font-medium text-gray-500"
                                    >
                                        {{
                                            actionFieldLabel(
                                                action.provider,
                                                action.type,
                                                key
                                            )
                                        }}
                                    </dt>

                                    <dd
                                        class="break-words text-gray-700"
                                    >
                                        {{
                                            Array.isArray(value)
                                                ? value.join(', ')
                                                : value
                                        }}
                                    </dd>
                                </div>
                            </dl>
                        </div>
                    </div>
                </div>

                <!-- ======================================= -->
                <!-- ACTIVIDAD -->
                <!-- ======================================= -->

                <div
                    class="mt-6 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm"
                >
                    <div
                        class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"
                    >
                        <div>
                            <h3
                                class="text-lg font-semibold text-gray-900"
                            >
                                Actividad reciente
                            </h3>

                            <p
                                class="mt-1 text-sm text-gray-500"
                            >
                                Acá podés revisar cada intento de ejecución
                                y su resultado.
                            </p>
                        </div>

                        <span
                            class="w-fit rounded-full bg-purple-50 px-3 py-1 text-xs font-semibold text-[#581C87]"
                        >
                            {{
                                automation.executions?.length ??
                                0
                            }}
                            {{
                                automation.executions
                                    ?.length === 1
                                    ? 'ejecución'
                                    : 'ejecuciones'
                            }}
                        </span>
                    </div>

                    <div
                        v-if="
                            !automation.executions?.length
                        "
                        class="mt-5 rounded-xl border border-gray-200 bg-gray-50 p-5"
                    >
                        <p
                            class="font-medium text-gray-800"
                        >
                            Todavía no hay actividad
                        </p>

                        <p
                            class="mt-1 text-sm text-gray-600"
                        >
                            Cuando FlowHub intente ejecutar esta
                            automatización, los resultados aparecerán acá.
                        </p>
                    </div>

                    <div
                        v-else
                        class="mt-5 space-y-3"
                    >
                        <div
                            v-for="execution in automation.executions"
                            :key="execution.id"
                            class="overflow-hidden rounded-xl border border-gray-200"
                        >
                            <button
                                type="button"
                                class="flex w-full items-center justify-between gap-4 p-4 text-left transition hover:bg-gray-50"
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
                                        {{
                                            formatDate(
                                                execution.created_at
                                            )
                                        }}
                                    </p>
                                </div>

                                <span
                                    class="text-sm font-semibold text-[#581C87]"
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
                                class="border-t border-gray-200 bg-gray-50 p-5"
                            >
                                <div
                                    class="grid gap-3 sm:grid-cols-3"
                                >
                                    <div
                                        class="rounded-lg bg-white p-3"
                                    >
                                        <p
                                            class="text-xs font-semibold uppercase tracking-wide text-gray-400"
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

                                    <div
                                        class="rounded-lg bg-white p-3"
                                    >
                                        <p
                                            class="text-xs font-semibold uppercase tracking-wide text-gray-400"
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

                                    <div
                                        class="rounded-lg bg-white p-3"
                                    >
                                        <p
                                            class="text-xs font-semibold uppercase tracking-wide text-gray-400"
                                        >
                                            Acciones intentadas
                                        </p>

                                        <p
                                            class="mt-1 text-sm text-gray-700"
                                        >
                                            {{
                                                execution.steps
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
                                    class="mt-4 rounded-lg border border-red-200 bg-red-50 p-4"
                                >
                                    <p
                                        class="font-semibold text-red-700"
                                    >
                                        No se pudo completar
                                    </p>

                                    <p
                                        class="mt-1 text-sm text-red-700"
                                    >
                                        {{
                                            execution.error
                                        }}
                                    </p>
                                </div>

                                <!-- PASOS -->
                                <div
                                    v-if="
                                        execution.steps?.length
                                    "
                                    class="mt-5"
                                >
                                    <h4
                                        class="text-sm font-semibold text-gray-800"
                                    >
                                        Resultado de las acciones
                                    </h4>

                                    <div
                                        class="mt-3 space-y-3"
                                    >
                                        <div
                                            v-for="(
                                                step,
                                                index
                                            ) in execution.steps"
                                            :key="step.id"
                                            class="rounded-lg border border-gray-200 bg-white p-4"
                                        >
                                            <div
                                                class="flex flex-wrap items-start justify-between gap-3"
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
                                                class="mt-3 rounded-lg bg-red-50 p-3 text-sm text-red-700"
                                            >
                                                {{
                                                    step.error
                                                }}
                                            </div>

                                            <details
                                                class="mt-4"
                                            >
                                                <summary
                                                    class="cursor-pointer text-xs font-semibold text-[#581C87]"
                                                >
                                                    Ver información técnica
                                                </summary>

                                                <div
                                                    class="mt-3 grid gap-3 lg:grid-cols-2"
                                                >
                                                    <div>
                                                        <p
                                                            class="text-xs font-semibold text-gray-500"
                                                        >
                                                            Datos recibidos
                                                        </p>

                                                        <pre
                                                            class="mt-1 max-h-48 overflow-auto whitespace-pre-wrap rounded-lg bg-gray-50 p-3 text-xs text-gray-600"
                                                        >{{ formatJson(step.input) }}</pre>
                                                    </div>

                                                    <div>
                                                        <p
                                                            class="text-xs font-semibold text-gray-500"
                                                        >
                                                            Resultado
                                                        </p>

                                                        <pre
                                                            class="mt-1 max-h-48 overflow-auto whitespace-pre-wrap rounded-lg bg-gray-50 p-3 text-xs text-gray-600"
                                                        >{{ formatJson(step.output) }}</pre>
                                                    </div>
                                                </div>
                                            </details>
                                        </div>
                                    </div>
                                </div>

                                <!-- DATOS TÉCNICOS GENERALES -->
                                <details
                                    class="mt-5 rounded-lg border border-gray-200 bg-white p-4"
                                >
                                    <summary
                                        class="cursor-pointer text-sm font-semibold text-[#581C87]"
                                    >
                                        Ver información técnica de esta ejecución
                                    </summary>

                                    <div
                                        class="mt-4 grid gap-4 lg:grid-cols-2"
                                    >
                                        <div>
                                            <p
                                                class="text-xs font-semibold uppercase tracking-wide text-gray-400"
                                            >
                                                Datos recibidos
                                            </p>

                                            <pre
                                                class="mt-2 max-h-64 overflow-auto whitespace-pre-wrap rounded-lg bg-gray-50 p-3 text-xs text-gray-600"
                                            >{{ formatJson(execution.input) }}</pre>
                                        </div>

                                        <div>
                                            <p
                                                class="text-xs font-semibold uppercase tracking-wide text-gray-400"
                                            >
                                                Resultado final
                                            </p>

                                            <pre
                                                class="mt-2 max-h-64 overflow-auto whitespace-pre-wrap rounded-lg bg-gray-50 p-3 text-xs text-gray-600"
                                            >{{ formatJson(execution.output) }}</pre>
                                        </div>
                                    </div>
                                </details>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- BOTONES -->
                <div
                    class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end"
                >
                    <Link
                        href="/automations"
                        class="rounded-lg border border-gray-300 px-5 py-2.5 text-center text-sm font-semibold text-gray-700 transition hover:bg-gray-50"
                    >
                        Volver
                    </Link>

                    <Link
                        :href="`/automations/${automation.id}/edit`"
                        class="rounded-lg bg-[#581C87] px-6 py-2.5 text-center text-sm font-semibold text-white transition hover:bg-purple-800"
                    >
                        Editar automatización
                    </Link>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
