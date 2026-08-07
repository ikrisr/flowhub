<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                Dashboard
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">

                <div class="grid gap-6 md:grid-cols-2">

                    <!-- MIS AUTOMATIZACIONES -->
                    <div
                        class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm"
                    >
                        <h3 class="text-lg font-semibold text-gray-900">
                            Mis automatizaciones
                        </h3>

                        <p class="mt-2 text-sm text-gray-600">
                            Creá, consultá y administrá tus flujos automáticos.
                        </p>

                        <div class="mt-5 flex flex-wrap gap-3">
                            <Link
                                href="/automations"
                                class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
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

                    <!-- CATÁLOGO DE DISPARADORES -->
                    <div
                        class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm"
                    >
                        <h3 class="text-lg font-semibold text-gray-900">
                            Catálogo de disparadores
                        </h3>

                        <p class="mt-2 text-sm text-gray-600">
                            Consultá los eventos disponibles para iniciar una automatización.
                        </p>

                        <div class="mt-4 space-y-2 text-sm text-gray-700">
                            <div class="rounded-md bg-gray-50 px-4 py-3">
                                Programado
                            </div>

                            <div class="rounded-md bg-gray-50 px-4 py-3">
                                Webhook
                            </div>

                            <div class="rounded-md bg-gray-50 px-4 py-3">
                                Polling
                            </div>
                        </div>

                        <div class="mt-5">
                            <button
                                type="button"
                                disabled
                                class="cursor-not-allowed rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-400"
                            >
                                Ver catálogo
                            </button>
                        </div>
                    </div>

                    <!-- CATÁLOGO DE ACCIONES -->
                    <div
                        class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm"
                    >
                        <h3 class="text-lg font-semibold text-gray-900">
                            Catálogo de acciones
                        </h3>

                        <p class="mt-2 text-sm text-gray-600">
                            Consultá las acciones disponibles para los proveedores conectados.
                        </p>

                        <div class="mt-4 space-y-2 text-sm text-gray-700">
                            <div class="rounded-md bg-gray-50 px-4 py-3">
                                GitHub
                            </div>

                            <div class="rounded-md bg-gray-50 px-4 py-3">
                                Discord
                            </div>
                        </div>

                        <div class="mt-5">
                            <button
                                type="button"
                                disabled
                                class="cursor-not-allowed rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-400"
                            >
                                Ver catálogo
                            </button>
                        </div>
                    </div>

                    <!-- CÓMO FUNCIONA -->
                    <div
                        class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm"
                    >
                        <h3 class="text-lg font-semibold text-gray-900">
                            ¿Cómo funciona FlowHub?
                        </h3>

                        <p class="mt-2 text-sm text-gray-600">
                            Una automatización combina un disparador, condiciones
                            opcionales y una o más acciones.
                        </p>

                        <div class="mt-4 rounded-md bg-gray-50 p-4">
                            <p class="text-sm text-gray-700">
                                <strong>Cuando</strong> ocurra un evento
                            </p>

                            <p class="mt-2 text-sm text-gray-700">
                                <strong>Si</strong> se cumplen las condiciones
                            </p>

                            <p class="mt-2 text-sm text-gray-700">
                                <strong>Entonces</strong> ejecutá las acciones
                            </p>
                        </div>
                    </div>

                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
