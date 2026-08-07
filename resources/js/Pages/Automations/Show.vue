<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    automation: {
        type: Object,
        required: true,
    },
});
</script>

<template>
    <Head :title="automation.name" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                Detalle de automatización
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-4xl sm:px-6 lg:px-8">

                <div class="overflow-hidden bg-white p-6 shadow-sm sm:rounded-lg">

                    <div class="mb-6 flex items-start justify-between">
                        <div>
                            <h3 class="text-2xl font-semibold text-gray-900">
                                {{ automation.name }}
                            </h3>

                            <p class="mt-1 text-gray-600">
                                {{ automation.description || 'Sin descripción' }}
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
                            {{ automation.is_active ? 'Activa' : 'Inactiva' }}
                        </span>
                    </div>

                    <div class="border-t py-5">
                        <h4 class="font-semibold text-gray-900">
                            Disparador
                        </h4>

                        <p class="mt-2 text-sm text-gray-600">
                            Tipo:
                            <strong>{{ automation.trigger?.type }}</strong>
                        </p>

                        <p
                            v-if="automation.trigger?.provider"
                            class="mt-1 text-sm text-gray-600"
                        >
                            Proveedor:
                            <strong>{{ automation.trigger.provider }}</strong>
                        </p>

                        <div
                            v-if="automation.trigger?.type === 'schedule'"
                            class="mt-3 rounded-md bg-gray-50 p-4"
                        >
                            <p class="text-sm text-gray-700">
                                Frecuencia:
                                <strong>
                                    {{ automation.trigger.config?.frequency }}
                                </strong>
                            </p>

                            <p
                                v-if="automation.trigger.config?.time"
                                class="mt-1 text-sm text-gray-700"
                            >
                                Hora:
                                <strong>
                                    {{ automation.trigger.config.time }}
                                </strong>
                            </p>
                        </div>

                       <div
                            v-if="automation.trigger?.type === 'webhook'"
                            class="mt-3 rounded-md bg-gray-50 p-4"
                        >
                            <p class="text-sm font-medium text-gray-700">
                                URL del webhook
                            </p>

                            <code class="mt-2 block break-all rounded bg-white p-3 text-sm text-gray-700">
                                http://flowhub.com/webhook/{{ automation.trigger.provider }}/{{ automation.trigger.webhook_token }}
                            </code>

                            <p class="mt-2 text-xs text-gray-500">
                                Usá esta URL para configurar el webhook en el proveedor.
                            </p>
                        </div>
                    </div>

                    <div class="border-t py-5">
                        <h4 class="font-semibold text-gray-900">
                            Condiciones
                        </h4>

                        <p class="mt-2 text-sm text-gray-600">
                            {{ automation.conditions.length }}
                            condición(es)
                        </p>
                    </div>

                    <div class="border-t py-5">
                        <h4 class="font-semibold text-gray-900">
                            Acciones
                        </h4>

                        <p class="mt-2 text-sm text-gray-600">
                            {{ automation.actions.length }}
                            acción(es)
                        </p>
                    </div>

                    <div class="mt-6 flex justify-end">
                        <Link
                            href="/automations"
                            class="rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700"
                        >
                            Volver
                        </Link>
                    </div>

                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
