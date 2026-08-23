<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    executions: {
        type: Object,
        required: true,
    },

    providers: {
        type: Array,
        required: true,
    },

    actionCatalog: {
        type: Array,
        required: true,
    },

    filters: {
        type: Object,
        required: true,
    },
});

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

const statusLabel = (status) => statusLabels[status] ?? status;

const statusClass = (status) =>
    statusClasses[status] ?? 'bg-gray-100 text-gray-600';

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
    if (value === null || value === undefined) {
        return '—';
    }

    if (typeof value === 'object' && Object.keys(value).length === 0) {
        return '—';
    }

    return JSON.stringify(value, null, 2);
};

/*
 * Aplicaciones que participan en una ejecución: el proveedor del
 * disparador (si es webhook) más el proveedor de cada acción, sin
 * repetidos, en el orden en que aparecen.
 */
const executionProviders = (execution) => {
    /*
     * Un disparador MCP no tiene proveedor propio -para el usuario,
     * la aplicación que inició la ejecución es Claude Desktop (u otra
     * herramienta MCP conectada)-.
     */
    const trigger =
        execution.automation?.trigger?.type === 'mcp'
            ? 'claude'
            : execution.automation?.trigger?.provider;

    const actionProviders = (execution.automation?.actions ?? []).map(
        (action) => action.provider
    );

    return [...new Set([trigger, ...actionProviders].filter(Boolean))];
};

const providerLabel = (provider) =>
    props.providers.find((item) => item.value === provider)?.label ??
    provider;

const actionDefinition = (provider, type) =>
    props.actionCatalog
        .find((group) => group.provider === provider)
        ?.actions?.find((action) => action.type === type);

const actionLabel = (provider, type) =>
    actionDefinition(provider, type)?.label ?? type;

const applyProviderFilter = (provider) => {
    router.get(
        route('history.index'),
        provider ? { provider } : {},
        { preserveState: true, replace: true }
    );
};

const selectedExecution = ref(null);

const openExecution = (execution) => {
    selectedExecution.value = execution;
};

const closeModal = () => {
    selectedExecution.value = null;
};
</script>

<template>
    <Head title="Historial" />

    <AuthenticatedLayout>
        <template #header>
            <div>
                <h2 class="text-2xl font-semibold leading-tight text-[#581C87]">
                    Historial
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Todas las ejecuciones de tus automatizaciones, sin importar cuál las disparó.
                </p>
            </div>
        </template>

        <div class="py-6">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="overflow-hidden rounded-2xl bg-white shadow-sm">
                    <div class="border-b border-gray-100 p-6">
                        <label for="provider_filter" class="text-sm font-medium text-gray-700">
                            Filtrá por tus aplicaciones
                        </label>

                        <div class="mt-2">
                            <select
                                id="provider_filter"
                                :value="filters.provider ?? ''"
                                class="rounded-md border-gray-300 bg-white text-sm shadow-sm"
                                @change="applyProviderFilter($event.target.value)"
                            >
                                <option value="">Todas</option>

                                <option
                                    v-for="provider in providers"
                                    :key="provider.value"
                                    :value="provider.value"
                                >
                                    {{ provider.label }}
                                </option>
                            </select>
                        </div>
                    </div>

                    <div
                        v-if="executions.data.length === 0"
                        class="p-10 text-center text-sm text-gray-500"
                    >
                        Todavía no hay ejecuciones{{ filters.provider ? ' para esta aplicación' : '' }}.
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full">
                            <thead>
                                <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                                    <th class="py-3 pl-6 pr-4">Automatización</th>
                                    <th class="py-3 pr-4">Aplicaciones</th>
                                    <th class="py-3 pr-4">Estado</th>
                                    <th class="py-3 pr-6 text-right">Fecha</th>
                                </tr>
                            </thead>

                            <tbody>
                                <tr
                                    v-for="execution in executions.data"
                                    :key="execution.id"
                                    class="cursor-pointer rounded-lg transition hover:bg-gray-50"
                                    @click="openExecution(execution)"
                                >
                                    <td class="py-4 pl-6 pr-4">
                                        <Link
                                            v-if="execution.automation"
                                            :href="route('automations.show', execution.automation.id)"
                                            class="font-medium text-[#581C87] hover:underline"
                                            @click.stop
                                        >
                                            {{ execution.automation.name }}
                                        </Link>

                                        <span v-else class="text-gray-400">
                                            Automatización eliminada
                                        </span>

                                        <p class="mt-0.5 text-xs text-gray-400">
                                            Ejecución #{{ execution.id }}
                                        </p>
                                    </td>

                                    <td class="py-4 pr-4">
                                        <div class="flex flex-wrap gap-1.5">
                                            <span
                                                v-for="provider in executionProviders(execution)"
                                                :key="provider"
                                                class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600"
                                            >
                                                {{ providerLabel(provider) }}
                                            </span>
                                        </div>
                                    </td>

                                    <td class="py-4 pr-4">
                                        <span
                                            class="rounded-full px-2.5 py-1 text-xs font-semibold"
                                            :class="statusClass(execution.status)"
                                        >
                                            {{ statusLabel(execution.status) }}
                                        </span>
                                    </td>

                                    <td class="py-4 pr-6 text-right text-sm text-gray-500">
                                        {{ formatDate(execution.created_at) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div
                        v-if="executions.data.length > 0 && executions.links.length > 3"
                        class="flex flex-wrap items-center gap-1 border-t border-gray-100 p-4"
                    >
                        <template v-for="(link, index) in executions.links" :key="index">
                            <span
                                v-if="!link.url"
                                class="rounded-md px-3 py-1.5 text-sm text-gray-300"
                                v-html="link.label"
                            />

                            <Link
                                v-else
                                :href="link.url"
                                preserve-scroll
                                class="rounded-md px-3 py-1.5 text-sm"
                                :class="
                                    link.active
                                        ? 'bg-[#581C87] text-white'
                                        : 'text-gray-600 hover:bg-gray-100'
                                "
                                v-html="link.label"
                            />
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- ======================================= -->
        <!-- MODAL: DETALLE DE LA EJECUCIÓN -->
        <!-- ======================================= -->

        <Modal :show="selectedExecution !== null" max-width="2xl" @close="closeModal">
            <div v-if="selectedExecution" class="max-h-[85vh] overflow-y-auto p-6">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-lg font-semibold text-gray-900">
                                Ejecución #{{ selectedExecution.id }}
                            </h3>

                            <span
                                class="rounded-full px-2.5 py-1 text-xs font-semibold"
                                :class="statusClass(selectedExecution.status)"
                            >
                                {{ statusLabel(selectedExecution.status) }}
                            </span>
                        </div>

                        <Link
                            v-if="selectedExecution.automation"
                            :href="route('automations.show', selectedExecution.automation.id)"
                            class="mt-1 inline-block text-sm font-medium text-[#581C87] hover:underline"
                        >
                            {{ selectedExecution.automation.name }}
                        </Link>
                    </div>

                    <button
                        type="button"
                        class="shrink-0 rounded-md p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-600"
                        aria-label="Cerrar"
                        @click="closeModal"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="mt-5 grid gap-3 sm:grid-cols-3">
                    <div class="rounded-lg bg-gray-50 p-3">
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">
                            Inicio
                        </p>

                        <p class="mt-1 text-sm text-gray-700">
                            {{ formatDate(selectedExecution.started_at) }}
                        </p>
                    </div>

                    <div class="rounded-lg bg-gray-50 p-3">
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">
                            Finalización
                        </p>

                        <p class="mt-1 text-sm text-gray-700">
                            {{ formatDate(selectedExecution.finished_at) }}
                        </p>
                    </div>

                    <div class="rounded-lg bg-gray-50 p-3">
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">
                            Acciones intentadas
                        </p>

                        <p class="mt-1 text-sm text-gray-700">
                            {{ selectedExecution.steps?.length ?? 0 }}
                        </p>
                    </div>
                </div>

                <div
                    v-if="selectedExecution.error"
                    class="mt-4 rounded-lg border border-red-200 bg-red-50 p-4"
                >
                    <p class="font-semibold text-red-700">
                        No se pudo completar
                    </p>

                    <p class="mt-1 text-sm text-red-700">
                        {{ selectedExecution.error }}
                    </p>
                </div>

                <!-- PASOS -->
                <div v-if="selectedExecution.steps?.length" class="mt-5">
                    <h4 class="text-sm font-semibold text-gray-800">
                        Resultado de las acciones
                    </h4>

                    <div class="mt-3 space-y-3">
                        <div
                            v-for="(step, index) in selectedExecution.steps"
                            :key="step.id"
                            class="rounded-lg border border-gray-200 bg-white p-4"
                        >
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <p class="text-sm font-semibold text-gray-900">
                                        {{ index + 1 }}.
                                        {{
                                            step.action
                                                ? providerLabel(step.action.provider)
                                                : 'Acción'
                                        }}

                                        <template v-if="step.action">
                                            ·
                                            {{ actionLabel(step.action.provider, step.action.type) }}
                                        </template>
                                    </p>

                                    <p class="mt-1 text-xs text-gray-500">
                                        Intentos: {{ step.attempts ?? 0 }}
                                    </p>
                                </div>

                                <span
                                    class="rounded-full px-2.5 py-1 text-xs font-semibold"
                                    :class="statusClass(step.status)"
                                >
                                    {{ statusLabel(step.status) }}
                                </span>
                            </div>

                            <div
                                v-if="step.error"
                                class="mt-3 rounded-lg bg-red-50 p-3 text-sm text-red-700"
                            >
                                {{ step.error }}
                            </div>

                            <details class="mt-4">
                                <summary class="cursor-pointer text-xs font-semibold text-[#581C87]">
                                    Ver información técnica
                                </summary>

                                <div class="mt-3 grid gap-3 lg:grid-cols-2">
                                    <div>
                                        <p class="text-xs font-semibold text-gray-500">
                                            Datos recibidos
                                        </p>

                                        <pre class="mt-1 max-h-48 overflow-auto whitespace-pre-wrap rounded-lg bg-gray-50 p-3 text-xs text-gray-600">{{ formatJson(step.input) }}</pre>
                                    </div>

                                    <div>
                                        <p class="text-xs font-semibold text-gray-500">
                                            Resultado
                                        </p>

                                        <pre class="mt-1 max-h-48 overflow-auto whitespace-pre-wrap rounded-lg bg-gray-50 p-3 text-xs text-gray-600">{{ formatJson(step.output) }}</pre>
                                    </div>
                                </div>
                            </details>
                        </div>
                    </div>
                </div>

                <!-- DATOS TÉCNICOS GENERALES -->
                <details class="mt-5 rounded-lg border border-gray-200 bg-white p-4">
                    <summary class="cursor-pointer text-sm font-semibold text-[#581C87]">
                        Ver información técnica de esta ejecución
                    </summary>

                    <div class="mt-4 grid gap-4 lg:grid-cols-2">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">
                                Datos recibidos
                            </p>

                            <pre class="mt-2 max-h-64 overflow-auto whitespace-pre-wrap rounded-lg bg-gray-50 p-3 text-xs text-gray-600">{{ formatJson(selectedExecution.input) }}</pre>
                        </div>

                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">
                                Resultado final
                            </p>

                            <pre class="mt-2 max-h-64 overflow-auto whitespace-pre-wrap rounded-lg bg-gray-50 p-3 text-xs text-gray-600">{{ formatJson(selectedExecution.output) }}</pre>
                        </div>
                    </div>
                </details>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
