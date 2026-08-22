<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ProviderIcon from '@/Components/ProviderIcon.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    apps: {
        type: Array,
        required: true,
    },

    mcpConnected: {
        type: Boolean,
        required: true,
    },
});
</script>

<template>
    <Head title="Conexiones" />

    <AuthenticatedLayout>
        <template #header>
            <div>
                <h2
                    class="text-2xl font-semibold leading-tight text-[#581C87]"
                >
                    Conexiones
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Administrá las aplicaciones que pueden trabajar con FlowHub.
                </p>
            </div>
        </template>

        <div class="py-6">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

                <!-- ======================================= -->
                <!-- APLICACIONES CONECTADAS -->
                <!-- ======================================= -->

                <div
                    class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm"
                >
                    <div class="p-6">
                        <div class="mb-6">
                            <h3
                                class="text-lg font-semibold text-[#0B1440]"
                            >
                                Aplicaciones
                            </h3>

                            <p class="mt-1 text-sm text-gray-600">
                                Conectá las aplicaciones que querés usar
                                para iniciar automatizaciones o realizar acciones.
                            </p>
                        </div>

                        <div class="overflow-x-auto">
                            <table
                                class="min-w-full divide-y divide-gray-200"
                            >
                                <thead>
                                    <tr
                                        class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500"
                                    >
                                        <th class="py-3 pr-4">
                                            Aplicación
                                        </th>

                                        <th class="py-3 pr-4">
                                            Estado
                                        </th>

                                        <th class="py-3 pr-4">
                                            Cuenta vinculada
                                        </th>

                                        <th
                                            class="py-3 pr-4 text-right"
                                        >
                                            Acción
                                        </th>
                                    </tr>
                                </thead>

                                <tbody
                                    class="divide-y divide-gray-100"
                                >
                                    <tr
                                        v-for="app in apps"
                                        :key="app.provider"
                                    >
                                        <td class="py-4 pr-4">
                                            <div
                                                class="flex items-center gap-3"
                                            >
                                                <ProviderIcon
                                                    :provider="app.provider"
                                                    size="md"
                                                />

                                                <span
                                                    class="font-medium text-gray-900"
                                                >
                                                    {{ app.label }}
                                                </span>
                                            </div>
                                        </td>

                                        <td class="py-4 pr-4">
                                            <span
                                                class="rounded-full px-3 py-1 text-xs font-semibold"
                                                :class="
                                                    app.connected
                                                        ? 'bg-green-100 text-green-700'
                                                        : 'bg-gray-100 text-gray-600'
                                                "
                                            >
                                                {{
                                                    app.connected
                                                        ? 'Conectada'
                                                        : 'No conectada'
                                                }}
                                            </span>
                                        </td>

                                        <td
                                            class="py-4 pr-4 text-sm text-gray-600"
                                        >
                                            {{
                                                app.connected
                                                    ? (
                                                        app.account_name ??
                                                        'Cuenta vinculada'
                                                    )
                                                    : '—'
                                            }}
                                        </td>

                                        <td
                                            class="py-4 pr-4 text-right"
                                        >
                                            <a
                                                v-if="!app.connected"
                                                :href="
                                                    route(
                                                        'connections.redirect',
                                                        app.provider
                                                    )
                                                "
                                                class="inline-block rounded-lg bg-[#581C87] px-4 py-2 text-sm font-semibold text-white transition hover:bg-purple-800"
                                            >
                                                Conectar
                                            </a>

                                            <Link
                                                v-else
                                                :href="
                                                    route(
                                                        'connections.destroy',
                                                        app.connection_id
                                                    )
                                                "
                                                method="delete"
                                                as="button"
                                                class="inline-block rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-50"
                                            >
                                                Desconectar
                                            </Link>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- ======================================= -->
                <!-- APLICACIONES EXTERNAS / MCP -->
                <!-- ======================================= -->

                <div
                    class="mt-6 overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm"
                >
                    <div class="p-6">
                        <div class="mb-5">
                            <div
                                class="flex flex-wrap items-center gap-2"
                            >
                                <h3
                                    class="text-lg font-semibold text-[#0B1440]"
                                >
                                    Aplicaciones externas
                                </h3>

                                <span
                                    class="rounded-full bg-purple-50 px-2.5 py-1 text-xs font-semibold text-[#581C87]"
                                >
                                    MCP
                                </span>
                            </div>

                            <p
                                class="mt-1 max-w-3xl text-sm text-gray-600"
                            >
                                FlowHub también puede trabajar con asistentes
                                y herramientas compatibles con MCP.
                            </p>
                        </div>

                        <!-- CLAUDE -->
                        <div
                            class="rounded-xl border border-purple-100 bg-purple-50 p-5"
                        >
                            <div
                                class="flex flex-col gap-5 md:flex-row md:items-center md:justify-between"
                            >
                                <div
                                    class="flex items-start gap-4"
                                >
                                    <!-- ICONO -->
                                    <div
                                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white text-xl font-bold text-[#581C87] shadow-sm"
                                    >
                                        C
                                    </div>

                                    <div>
                                        <div
                                            class="flex flex-wrap items-center gap-2"
                                        >
                                            <h4
                                                class="font-semibold text-gray-900"
                                            >
                                                Claude Desktop
                                            </h4>

                                            <span
                                                class="rounded-full px-2.5 py-1 text-xs font-semibold"
                                                :class="
                                                    mcpConnected
                                                        ? 'bg-green-100 text-green-700'
                                                        : 'bg-gray-100 text-gray-600'
                                                "
                                            >
                                                {{
                                                    mcpConnected
                                                        ? 'Conectada'
                                                        : 'No conectada'
                                                }}
                                            </span>
                                        </div>

                                        <p
                                            class="mt-1 text-sm text-gray-600"
                                        >
                                            Claude puede consultar y activar
                                            automatizaciones creadas para
                                            aplicaciones externas.
                                        </p>

                                        <div
                                            class="mt-3 flex flex-wrap gap-2"
                                        >
                                            <span
                                                class="rounded-full bg-white px-3 py-1 text-xs font-medium text-gray-600"
                                            >
                                                Consultar automatizaciones
                                            </span>

                                            <span
                                                class="rounded-full bg-white px-3 py-1 text-xs font-medium text-gray-600"
                                            >
                                                Activar por nombre
                                            </span>

                                            <span
                                                class="rounded-full bg-white px-3 py-1 text-xs font-medium text-gray-600"
                                            >
                                                Sin claves visibles
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <Link
                                    v-if="!mcpConnected"
                                    :href="route('connections.mcp.store')"
                                    method="post"
                                    as="button"
                                    class="shrink-0 rounded-lg bg-[#581C87] px-5 py-2.5 text-center text-sm font-semibold text-white transition hover:bg-purple-800"
                                >
                                    Conectar
                                </Link>

                                <Link
                                    v-else
                                    :href="route('connections.mcp.destroy')"
                                    method="delete"
                                    as="button"
                                    class="shrink-0 rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-center text-sm font-semibold text-gray-700 transition hover:bg-gray-50"
                                >
                                    Desconectar
                                </Link>
                            </div>
                        </div>

                        <!-- INFORMACIÓN -->
                        <div
                            class="mt-4 rounded-xl border border-gray-200 bg-gray-50 p-4"
                        >
                            <div
                                class="flex items-start gap-3"
                            >
                                <div
                                    class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-white text-sm font-semibold text-[#581C87]"
                                >
                                    i
                                </div>

                                <div>
                                    <p
                                        class="text-sm font-medium text-gray-800"
                                    >
                                        ¿Cómo funciona?
                                    </p>

                                    <p
                                        class="mt-1 text-sm text-gray-600"
                                    >
                                        Las credenciales y la comunicación
                                        técnica se administran internamente.
                                        En FlowHub solo necesitás crear una
                                        automatización con la opción
                                        <strong>Desde una app externa</strong>.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
