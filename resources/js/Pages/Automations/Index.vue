<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';

defineProps({
    automations: {
        type: Array,
        required: true,
    },
});

const deleteAutomation = (automation) => {
    if (
        confirm(
            `¿Seguro que querés eliminar "${automation.name}"? Esta acción no se puede deshacer.`
        )
    ) {
        router.delete(`/automations/${automation.id}`);
    }
};
</script>

<template>
    <Head title="Automatizaciones" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-[#581C87]">
                Mis automatizaciones
            </h2>
        </template>

        <div class="py-4">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                    <div class="p-6">

                        <div class="mb-6 flex items-center justify-between">
                            <div>
                                <h3 class="text-lg font-semibold text-gray-900">
                                    Automatizaciones
                                </h3>

                                <p class="mt-1 text-sm text-gray-600">
                                    Creá y administrá tus flujos automáticos.
                                </p>
                            </div>

                            <Link
                                href="/automations/create"
                                class="rounded-md bg-gradient-to-r from-indigo-700 to-fuchsia-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:from-indigo-600 hover:to-fuchsia-500"
                            >
                                Nueva automatización
                            </Link>
                        </div>

                        <!-- Sin automatizaciones -->
                        <div
                            v-if="automations.length === 0"
                            class="rounded-lg border border-dashed border-gray-300 p-10 text-center"
                        >
                            <p class="font-medium text-gray-700">
                                Todavía no tenés automatizaciones.
                            </p>

                            <p class="mt-1 text-sm text-gray-500">
                                Creá tu primera automatización para comenzar.
                            </p>
                        </div>

                        <!-- Lista de automatizaciones -->
                        <div
                            v-else
                            class="space-y-4"
                        >
                            <div
                                v-for="automation in automations"
                                :key="automation.id"
                                class="neon-hover rounded-lg border border-gray-200 p-4"
                            >
                                <div class="flex items-center justify-between gap-4">

                                    <!-- Información -->
                                    <div>
                                        <h4 class="font-semibold text-gray-900">
                                            {{ automation.name }}
                                        </h4>

                                        <p class="text-sm text-gray-500">
                                            {{
                                                automation.description
                                                    || 'Sin descripción'
                                            }}
                                        </p>

                                        <p class="mt-2 text-xs text-gray-500">
                                            Tipo:

                                            <span class="font-medium text-gray-700">
                                                {{
                                                    automation.trigger?.type === 'schedule'
                                                        ? 'Programado'
                                                        : automation.trigger?.type === 'webhook'
                                                            ? 'Webhook'
                                                            : automation.trigger?.type === 'polling'
                                                                ? 'Polling'
                                                                : 'Sin disparador'
                                                }}
                                            </span>
                                        </p>

                                        <!-- Datos de trigger programado -->
                                        <p
                                            v-if="
                                                automation.trigger?.type === 'schedule'
                                                && automation.trigger?.config?.frequency
                                            "
                                            class="mt-1 text-xs text-gray-500"
                                        >
                                            Frecuencia:

                                            <span class="font-medium text-gray-700">
                                                {{
                                                    automation.trigger.config.frequency === 'daily'
                                                        ? 'Todos los días'
                                                        : automation.trigger.config.frequency === 'hourly'
                                                            ? 'Cada hora'
                                                            : automation.trigger.config.frequency === 'weekly'
                                                                ? 'Cada semana'
                                                                : automation.trigger.config.frequency === 'custom'
                                                                    ? 'Personalizado'
                                                                    : automation.trigger.config.frequency
                                                }}
                                            </span>

                                            <span
                                                v-if="automation.trigger.config.time"
                                            >
                                                a las
                                                {{ automation.trigger.config.time }}
                                            </span>
                                        </p>

                                        <!-- Datos de webhook -->
                                        <p
                                            v-if="automation.trigger?.type === 'webhook'"
                                            class="mt-1 text-xs text-gray-500"
                                        >
                                            Proveedor:

                                            <span class="font-medium capitalize text-gray-700">
                                                {{ automation.trigger.provider }}
                                            </span>
                                        </p>
                                    </div>

                                    <!-- Estado -->
                                    <div class="flex flex-1 justify-center">
                                        <span
                                            class="rounded-full px-3 py-1 text-xs font-semibold"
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

                                    <!-- Botones -->
                                    <div class="flex shrink-0 items-center gap-3">

                                        <!-- Ver -->
                                        <Link
                                            :href="`/automations/${automation.id}`"
                                            class="rounded-md border border-purple-400 px-4 py-2 text-sm font-semibold text-[#581C87] transition-colors duration-200 hover:bg-[#581C87] hover:text-white"
                                        >
                                            Ver
                                        </Link>

                                        <!-- Editar -->
                                        <Link
                                            :href="`/automations/${automation.id}/edit`"
                                            class="rounded-md border border-purple-400 px-4 py-2 text-sm font-semibold text-[#581C87] transition-colors duration-200 hover:bg-[#581C87] hover:text-white"
                                        >
                                            Editar
                                        </Link>

                                        <!-- Eliminar -->
                                        <button
                                            type="button"
                                            @click="deleteAutomation(automation)"
                                            class="rounded-md border border-red-300 px-4 py-2 text-sm font-semibold text-red-700 transition-colors duration-200 hover:bg-red-600 hover:text-white"
                                        >
                                            Eliminar
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.neon-hover {
    transition:
        box-shadow 0.3s ease,
        border-color 0.3s ease;
}

.neon-hover:hover {
    box-shadow:
        0 0 10px 2px rgba(79, 70, 229, 0.75),
        0 0 18px 4px rgba(217, 70, 239, 0.65);
}
</style>
