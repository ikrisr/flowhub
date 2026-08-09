<script setup>

import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import TriggerForm from '@/Components/Automations/TriggerForm.vue';
import ConditionsForm from '@/Components/Automations/ConditionsForm.vue';
import ActionsForm from '@/Components/Automations/ActionsForm.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    actionCatalog: {
        type: Array,
        required: true,
    },

    triggerCatalog: {
        type: Array,
        required: true,
    },
});


const form = useForm({
    name: '',
    description: '',
    is_active: false,

    trigger: {
        type: 'schedule',
        provider: '',
        config: {
            event: '',
            frequency: 'daily',
            time: '08:00',
            cron_expression: '',
        },
            },

    conditions: [],
    actions: [
    {
        provider: '',
        type: '',
        config: {},
    },
],
});

const submit = () => {
    form.post('/automations', {
        preserveScroll: true,

        onError: (errors) => {
            console.error('Errores al guardar:', errors);
        },
    });
};
</script>

<template>
    <Head title="Nueva automatización" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                Nueva automatización
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-4xl sm:px-6 lg:px-8">

                <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                    <div class="p-6">

                        <div class="mb-6">
                            <h3 class="text-lg font-semibold text-gray-900">
                                Crear automatización
                            </h3>

                            <p class="mt-1 text-sm text-gray-600">
                                Configurá el disparador, las condiciones y las acciones.
                            </p>
                        </div>

                        <form @submit.prevent="submit">

                            <!-- Información básica -->
                            <div class="space-y-4">

                                <!-- Nombre -->
                                <div>
                                    <label
                                        for="name"
                                        class="block text-sm font-medium text-gray-700"
                                    >
                                        Nombre
                                    </label>

                                    <input
                                        id="name"
                                        v-model="form.name"
                                        type="text"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                                        placeholder="Ej: Notificar nuevos issues"
                                    />

                                    <p
                                        v-if="form.errors.name"
                                        class="mt-1 text-sm text-red-600"
                                    >
                                        {{ form.errors.name }}
                                    </p>
                                </div>

                                <!-- Descripción -->
                                <div>
                                    <label
                                        for="description"
                                        class="block text-sm font-medium text-gray-700"
                                    >
                                        Descripción
                                    </label>

                                    <textarea
                                        id="description"
                                        v-model="form.description"
                                        rows="3"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                                        placeholder="Describí qué hará esta automatización"
                                    ></textarea>

                                    <p
                                        v-if="form.errors.description"
                                        class="mt-1 text-sm text-red-600"
                                    >
                                        {{ form.errors.description }}
                                    </p>
                                </div>

                                <!-- Activa / inactiva -->
                                <label class="flex items-center gap-2">
                                    <input
                                        v-model="form.is_active"
                                        type="checkbox"
                                        class="rounded border-gray-300"
                                    />

                                    <span class="text-sm text-gray-700">
                                        Activar automatización
                                    </span>
                                </label>

                            </div>

                           <!-- Disparador -->
                            <TriggerForm
                                :trigger="form.trigger"
                                :trigger-catalog="triggerCatalog"
                                :errors="form.errors"
                            />

                            <!-- Condiciones -->
                            <ConditionsForm
                                :conditions="form.conditions"
                                :trigger="form.trigger"
                                :errors="form.errors"
                            />

                            <!-- Acciones -->

                            <ActionsForm
                                :actions="form.actions"
                                :action-catalog="actionCatalog"
                                :errors="form.errors"
                            />

                            <!-- Botones -->
                            <div class="mt-8 flex justify-end gap-3 border-t pt-6">

                                <Link
                                    href="/automations"
                                    class="rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                                >
                                    Cancelar
                                </Link>

                                <button
                                    type="submit"
                                    :disabled="form.processing"
                                    class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    {{
                                        form.processing
                                            ? 'Guardando...'
                                            : 'Guardar automatización'
                                    }}
                                </button>

                            </div>

                        </form>

                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
