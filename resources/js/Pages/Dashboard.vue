<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ProviderIcon from '@/Components/ProviderIcon.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    stats: {
        type: Object,
        required: true,
    },

    actionProviders: {
        type: Array,
        required: true,
    },
});

const providerLabels = {
    github: 'GitHub',
    discord: 'Discord',
    linkedin: 'LinkedIn',
    slack: 'Slack',
    gmail: 'Gmail',
    google_calendar: 'Google Calendar',
};
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-3xl font-semibold leading-tight text-[#581C87]">
                Dashboard
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">

                <div class="grid grid-cols-1 gap-6">

                    <!-- MIS AUTOMATIZACIONES + CONEXIONES -->
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">

                        <!-- MIS AUTOMATIZACIONES -->
                        <div
                            class="rounded-lg bg-white p-6 shadow-sm transition-transform duration-300 hover:scale-105 hover:shadow-md"
                        >
                            <div class="flex items-start justify-between gap-4">
                                <div>
                                    <h3 class="text-lg font-semibold text-[#0B1440]">
                                        Mis automatizaciones
                                    </h3>

                                    <p class="mt-2 text-sm text-gray-600">
                                        Creá, consultá y administrá tus flujos automáticos.
                                    </p>
                                </div>

                                <div class="shrink-0 text-right">
                                    <p class="text-3xl font-bold text-[#581C87]">
                                        {{ stats.automationsActive }}
                                    </p>
                                    <p class="text-xs text-gray-500">
                                        activas de {{ stats.automationsTotal }}
                                    </p>
                                </div>
                            </div>

                            <div class="mt-5 flex flex-wrap gap-3">
                                <Link
                                    href="/automations"
                                    class="rounded-md bg-gradient-to-r from-indigo-700 to-fuchsia-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:from-indigo-600 hover:to-fuchsia-500"
                                >
                                    Ver automatizaciones
                                </Link>

                                <Link
                                    href="/automations/create"
                                    class="rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                                >
                                    Nueva automatización
                                </Link>
                            </div>
                        </div>

                        <!-- CONEXIONES -->
                        <div
                            class="rounded-lg bg-white p-6 shadow-sm transition-transform duration-300 hover:scale-105 hover:shadow-md"
                        >
                            <div class="flex items-start justify-between gap-4">
                                <div>
                                    <h3 class="text-lg font-semibold text-[#0B1440]">
                                        Conexiones
                                    </h3>

                                    <p class="mt-2 text-sm text-gray-600">
                                        Autorizá tus apps favoritas para usarlas en tus automatizaciones.
                                    </p>
                                </div>

                                <div class="shrink-0 text-right">
                                    <p class="text-3xl font-bold text-[#581C87]">
                                        {{ stats.connectionsConnected }}/{{ stats.connectionsTotal }}
                                    </p>
                                    <p class="text-xs text-gray-500">
                                        apps conectadas
                                    </p>
                                </div>
                            </div>

                            <div class="mt-5 flex flex-wrap gap-3">
                                <Link
                                    href="/connections"
                                    class="rounded-md bg-gradient-to-r from-indigo-700 to-fuchsia-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:from-indigo-600 hover:to-fuchsia-500"
                                >
                                    Ver conexiones
                                </Link>
                            </div>
                        </div>
                    </div>

                    <!-- CATÁLOGOS -->
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">

                        <!-- CATÁLOGO DE DISPARADORES -->
                        <div
                            class="rounded-lg bg-white p-6 shadow-sm transition-transform duration-300 hover:scale-105 hover:shadow-md"
                        >
                            <h3 class="text-lg font-semibold text-[#0B1440]">
                                Catálogo de disparadores
                            </h3>

                            <p class="mt-2 text-sm text-gray-600">
                                Consultá los eventos disponibles para iniciar una automatización.
                            </p>

                            <div class="mt-4 flex flex-wrap gap-2">
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-gray-200 bg-gray-50 px-3 py-1.5 text-sm font-medium text-gray-700">
                                    <svg class="h-4 w-4 text-fuchsia-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0Z" />
                                    </svg>
                                    Programado
                                </span>

                                <span class="inline-flex items-center gap-1.5 rounded-full border border-gray-200 bg-gray-50 px-3 py-1.5 text-sm font-medium text-gray-700">
                                    <svg class="h-4 w-4 text-fuchsia-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 010 5.656l-3 3a4 4 0 01-5.656-5.656l1.5-1.5M10.172 13.828a4 4 0 010-5.656l3-3a4 4 0 015.656 5.656l-1.5 1.5" />
                                    </svg>
                                    Webhook
                                </span>

                                <span class="inline-flex items-center gap-1.5 rounded-full border border-gray-200 bg-gray-50 px-3 py-1.5 text-sm font-medium text-gray-700">
                                    <svg class="h-4 w-4 text-fuchsia-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 7.5l3 2.25-3 2.25m4.5 0h3M3.75 3h16.5c.621 0 1.125.504 1.125 1.125v15.75c0 .621-.504 1.125-1.125 1.125H3.75A1.125 1.125 0 012.625 19.875V4.125C2.625 3.504 3.129 3 3.75 3z" />
                                    </svg>
                                    MCP
                                </span>
                            </div>

                            <div class="mt-5">
                                <Link
                                    href="/catalog/triggers"
                                    class="rounded-md border border-purple-400 px-4 py-2 text-sm font-semibold text-[#581C87] hover:bg-purple-50"
                                >
                                    Ver catálogo
                                </Link>
                            </div>
                        </div>

                        <!-- CATÁLOGO DE ACCIONES -->
                        <div
                            class="rounded-lg bg-white p-6 shadow-sm transition-transform duration-300 hover:scale-105 hover:shadow-md"
                        >
                            <h3 class="text-lg font-semibold text-[#0B1440]">
                                Catálogo de acciones
                            </h3>

                            <p class="mt-2 text-sm text-gray-600">
                                Consultá las acciones disponibles para los proveedores conectados.
                            </p>

                            <div class="mt-4 flex flex-wrap gap-2">
                                <span
                                    v-for="provider in actionProviders"
                                    :key="provider"
                                    class="inline-flex items-center gap-1.5 rounded-full border border-gray-200 bg-gray-50 px-3 py-1.5 text-sm font-medium text-gray-700"
                                >
                                    <ProviderIcon :provider="provider" size="xs" />
                                    {{ providerLabels[provider] ?? provider }}
                                </span>
                            </div>

                            <div class="mt-5">
                                <Link
                                    href="/catalog/actions"
                                    class="rounded-md border border-purple-400 px-4 py-2 text-sm font-semibold text-[#581C87] hover:bg-purple-50"
                                >
                                    Ver catálogo
                                </Link>
                            </div>
                        </div>
                    </div>

                    <!-- CÓMO FUNCIONA -->
                    <div
                        class="rounded-lg bg-white p-6 shadow-sm transition-transform duration-300 hover:scale-105 hover:shadow-md"
                    >
                        <h3 class="text-center text-2xl font-bold text-[#581C87]">
                            ¿Cómo funciona FlowHub?
                        </h3>

                        <p class="mt-2 text-center text-sm text-gray-600">
                            Una automatización combina un disparador, condiciones
                            opcionales y una o más acciones.
                        </p>

                        <div class="mt-6 flex flex-col items-center gap-4 sm:flex-row sm:justify-center sm:gap-3">
                            <!-- Cuando -->
                            <div class="flex w-40 flex-col items-center text-center">
                                <span class="flex h-12 w-12 items-center justify-center rounded-full bg-gradient-to-br from-indigo-700 to-fuchsia-600 text-white shadow-sm">
                                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7Z" />
                                    </svg>
                                </span>
                                <p class="mt-2 text-sm text-gray-700">
                                    <strong class="text-[#581C87]">Cuando</strong> ocurra un evento
                                </p>
                            </div>

                            <svg class="h-6 w-6 shrink-0 rotate-90 text-fuchsia-400 sm:rotate-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                            </svg>

                            <!-- Si -->
                            <div class="flex w-40 flex-col items-center text-center">
                                <span class="flex h-12 w-12 items-center justify-center rounded-full bg-gradient-to-br from-indigo-700 to-fuchsia-600 text-white shadow-sm">
                                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 4h18l-7 8v6l-4 2v-8L3 4Z" />
                                    </svg>
                                </span>
                                <p class="mt-2 text-sm text-gray-700">
                                    <strong class="text-[#581C87]">Si</strong> se cumplen las condiciones
                                </p>
                            </div>

                            <svg class="h-6 w-6 shrink-0 rotate-90 text-fuchsia-400 sm:rotate-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                            </svg>

                            <!-- Entonces -->
                            <div class="flex w-40 flex-col items-center text-center">
                                <span class="flex h-12 w-12 items-center justify-center rounded-full bg-gradient-to-br from-indigo-700 to-fuchsia-600 text-white shadow-sm">
                                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                    </svg>
                                </span>
                                <p class="mt-2 text-sm text-gray-700">
                                    <strong class="text-[#581C87]">Entonces</strong> ejecutá las acciones
                                </p>
                            </div>
                        </div>
                    </div>

                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
