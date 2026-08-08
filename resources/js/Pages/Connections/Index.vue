<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    apps: {
        type: Array,
        required: true,
    },
});

const providerColors = {
    github: 'bg-gray-900',
    discord: 'bg-indigo-500',
};
</script>

<template>
    <Head title="Conexiones" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-[#0B1440]">
                Conexiones
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="mb-6">
                            <h3 class="text-lg font-semibold text-[#0B1440]">
                                Apps conectadas
                            </h3>

                            <p class="mt-1 text-sm text-gray-600">
                                Autorizá tus apps favoritas para usarlas como disparadores o acciones en tus automatizaciones.
                            </p>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead>
                                    <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                                        <th class="py-3 pr-4">App</th>
                                        <th class="py-3 pr-4">Estado</th>
                                        <th class="py-3 pr-4">Cuenta vinculada</th>
                                        <th class="py-3 pr-4 text-right">Acción</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    <tr v-for="app in apps" :key="app.provider">
                                        <td class="py-4 pr-4">
                                            <div class="flex items-center gap-3">
                                                <span
                                                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-semibold text-white"
                                                    :class="providerColors[app.provider] ?? 'bg-gray-400'"
                                                >
                                                    {{ app.label.charAt(0) }}
                                                </span>
                                                <span class="font-medium text-gray-900">{{ app.label }}</span>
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
                                                {{ app.connected ? 'Conectada' : 'No conectada' }}
                                            </span>
                                        </td>

                                        <td class="py-4 pr-4 text-sm text-gray-600">
                                            {{ app.connected ? (app.account_name ?? 'Cuenta vinculada') : '—' }}
                                        </td>

                                        <td class="py-4 pr-4 text-right">
                                            <a
                                                v-if="!app.connected"
                                                :href="route('connections.redirect', app.provider)"
                                                class="inline-block rounded-md bg-gradient-to-r from-indigo-700 to-fuchsia-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:from-indigo-600 hover:to-fuchsia-500"
                                            >
                                                Conectar
                                            </a>

                                            <Link
                                                v-else
                                                :href="route('connections.destroy', app.connection_id)"
                                                method="delete"
                                                as="button"
                                                class="inline-block rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50"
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
            </div>
        </div>
    </AuthenticatedLayout>
</template>
