<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import TriggerForm from '@/Components/Automations/TriggerForm.vue';
import ConditionsForm from '@/Components/Automations/ConditionsForm.vue';
import ActionsForm from '@/Components/Automations/ActionsForm.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    automation: {
        type: Object,
        required: true,
    },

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
    name: props.automation.name ?? '',
    description: props.automation.description ?? '',
    is_active: Boolean(props.automation.is_active),

    trigger: {
        type: props.automation.trigger?.type ?? 'schedule',
        provider: props.automation.trigger?.provider ?? '',

       config: {
            event:
                props.automation.trigger?.config?.event ?? '',

            frequency:
                props.automation.trigger?.config?.frequency ?? 'daily',

            time:
                props.automation.trigger?.config?.time ?? '08:00',

            cron_expression:
                props.automation.trigger?.config?.cron_expression ?? '',
        },
    },

    conditions: (props.automation.conditions ?? []).map((condition) => ({
        field: condition.field,
        operator: condition.operator,
        value: condition.value,
        logic: condition.logic ?? 'and',
    })),

    actions: (props.automation.actions ?? []).length
    ? props.automation.actions.map((action) => ({
        provider: action.provider,
        type: action.type,
        config: action.config ?? {},
    }))
    : [
        {
            provider: '',
            type: '',
            config: {},
        },
    ],
});

const submit = () => {
    form.patch(`/automations/${props.automation.id}`, {
        preserveScroll: true,

        onError: (errors) => {
            console.error('Errores al actualizar:', errors);
        },
    });
};
</script>

<template>
    <Head :title="`Editar ${automation.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-3xl font-semibold leading-tight text-[#581C87]">
                Editar automatización
            </h2>
        </template>

        <div class="pb-12 pt-4">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                    <div class="p-6">

                        <div class="mb-6">
                            <h3 class="text-lg font-semibold text-gray-900">
                                {{ automation.name }}
                            </h3>

                            <p class="mt-1 text-sm text-gray-600">
                                Modificá la configuración de esta automatización.
                            </p>
                        </div>

                        <form @submit.prevent="submit">

                            <!-- Información básica -->
                            <div class="space-y-4">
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
                                    />

                                    <p
                                        v-if="form.errors.name"
                                        class="mt-1 text-sm text-red-600"
                                    >
                                        {{ form.errors.name }}
                                    </p>
                                </div>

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
                                    ></textarea>

                                    <p
                                        v-if="form.errors.description"
                                        class="mt-1 text-sm text-red-600"
                                    >
                                        {{ form.errors.description }}
                                    </p>
                                </div>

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
                                    :href="`/automations/${automation.id}`"
                                    class="rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                                >
                                    Cancelar
                                </Link>

                                <button
                                    type="submit"
                                    :disabled="form.processing"
                                    class="rounded-md bg-[#581C87] px-4 py-2 text-sm font-semibold text-white hover:bg-purple-950 disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    {{
                                        form.processing
                                            ? 'Guardando...'
                                            : 'Guardar cambios'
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
