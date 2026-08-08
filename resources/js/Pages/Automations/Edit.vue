<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    automation: {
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
});

const providerLabels = {
    github: 'GitHub',
    discord: 'Discord',
    linkedin: 'LinkedIn',
    slack: 'Slack',
    gmail: 'Gmail',
    google_calendar: 'Google Calendar',
};

const form = useForm({
    name: props.automation.name ?? '',
    description: props.automation.description ?? '',
    is_active: Boolean(props.automation.is_active),

    trigger: {
        type: props.automation.trigger?.type ?? 'schedule',
        provider: props.automation.trigger?.provider ?? '',

        config: {
            frequency:
                props.automation.trigger?.config?.frequency ?? 'daily',

            time:
                props.automation.trigger?.config?.time ?? '08:00',

            cron_expression:
                props.automation.trigger?.config?.cron_expression ?? '',
        },
    },

    conditions: props.automation.conditions ?? [],
    actions: (props.automation.actions ?? []).map((action) => ({
        provider: action.provider,
        type: action.type,
        config: action.config ?? {},
    })),
});

const actionTypesFor = (provider) =>
    props.actionCatalog.find((group) => group.provider === provider)?.actions ?? [];

const fieldsFor = (provider, type) =>
    actionTypesFor(provider).find((action) => action.type === type)?.fields ?? [];

const addAction = () => {
    form.actions.push({ provider: '', type: '', config: {} });
};

const removeAction = (index) => {
    form.actions.splice(index, 1);
};

const onActionProviderChange = (action) => {
    action.type = '';
    action.config = {};
};

const onActionTypeChange = (action) => {
    action.config = {};
};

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
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                Editar automatización
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-4xl sm:px-6 lg:px-8">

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

                            <!-- Trigger -->
                            <div class="mt-8 border-t pt-6">

                                <h3 class="text-lg font-semibold text-gray-900">
                                    Disparador
                                </h3>

                                <p class="mb-4 mt-1 text-sm text-gray-500">
                                    Modificá el evento que inicia la automatización.
                                </p>

                                <label
                                    for="trigger_type"
                                    class="block text-sm font-medium text-gray-700"
                                >
                                    Tipo de disparador
                                </label>

                                <select
                                    id="trigger_type"
                                    v-model="form.trigger.type"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                                >
                                    <option value="schedule">
                                        Programado
                                    </option>

                                    <option value="webhook">
                                        Webhook
                                    </option>

                                    <option value="polling">
                                        Polling
                                    </option>
                                </select>

                                <!-- PROGRAMADO -->
                                <div
                                    v-if="form.trigger.type === 'schedule'"
                                    class="mt-4 space-y-4"
                                >
                                    <div>
                                        <label
                                            for="frequency"
                                            class="block text-sm font-medium text-gray-700"
                                        >
                                            Frecuencia
                                        </label>

                                        <select
                                            id="frequency"
                                            v-model="form.trigger.config.frequency"
                                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                                        >
                                            <option value="hourly">
                                                Cada hora
                                            </option>

                                            <option value="daily">
                                                Todos los días
                                            </option>

                                            <option value="weekly">
                                                Cada semana
                                            </option>

                                            <option value="custom">
                                                Personalizado (Cron)
                                            </option>
                                        </select>
                                    </div>

                                    <div
                                        v-if="
                                            form.trigger.config.frequency === 'daily'
                                        "
                                    >
                                        <label
                                            for="schedule_time"
                                            class="block text-sm font-medium text-gray-700"
                                        >
                                            Hora
                                        </label>

                                        <input
                                            id="schedule_time"
                                            v-model="form.trigger.config.time"
                                            type="time"
                                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                                        />
                                    </div>

                                    <div
                                        v-if="
                                            form.trigger.config.frequency === 'custom'
                                        "
                                    >
                                        <label
                                            for="cron_expression"
                                            class="block text-sm font-medium text-gray-700"
                                        >
                                            Expresión Cron
                                        </label>

                                        <input
                                            id="cron_expression"
                                            v-model="form.trigger.config.cron_expression"
                                            type="text"
                                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                                            placeholder="Ej: 0 8 * * *"
                                        />
                                    </div>
                                </div>

                                <!-- WEBHOOK -->
                                <div
                                    v-if="form.trigger.type === 'webhook'"
                                    class="mt-4"
                                >
                                    <label
                                        for="webhook_provider"
                                        class="block text-sm font-medium text-gray-700"
                                    >
                                        Proveedor
                                    </label>

                                    <select
                                        id="webhook_provider"
                                        v-model="form.trigger.provider"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                                    >
                                        <option value="">
                                            Seleccioná un proveedor
                                        </option>

                                        <option v-for="provider in providers" :key="provider" :value="provider">
                                            {{ providerLabels[provider] ?? provider }}
                                        </option>
                                    </select>

                                    <p
                                        v-if="automation.trigger?.webhook_token"
                                        class="mt-3 text-sm text-gray-500"
                                    >
                                        El token actual del webhook se conservará
                                        mientras siga siendo de tipo Webhook.
                                    </p>
                                </div>

                                <!-- POLLING -->
                                <div
                                    v-if="form.trigger.type === 'polling'"
                                    class="mt-4"
                                >
                                    <p class="text-sm text-gray-500">
                                        La configuración detallada de Polling se agregará
                                        posteriormente.
                                    </p>
                                </div>

                            </div>

                            <!-- Condiciones -->
                            <div class="mt-8 border-t pt-6">
                                <h3 class="text-lg font-semibold text-gray-900">
                                    Condiciones
                                </h3>

                                <p class="mt-1 text-sm text-gray-500">
                                    Esta automatización tiene
                                    {{ form.conditions.length }}
                                    condición(es).
                                </p>
                            </div>

                            <!-- Acciones -->
                            <div class="mt-8 border-t pt-6">

                                <h3 class="text-lg font-semibold text-gray-900">
                                    Acciones
                                </h3>

                                <p class="mt-1 text-sm text-gray-500">
                                    Se ejecutan en orden cuando se activa la automatización. Podés encadenar acciones de distintos proveedores.
                                </p>

                                <div
                                    v-for="(action, index) in form.actions"
                                    :key="index"
                                    class="mt-4 rounded-md border border-gray-200 p-4"
                                >
                                    <div class="flex items-center justify-between">
                                        <span class="text-sm font-semibold text-gray-700">
                                            Acción {{ index + 1 }}
                                        </span>

                                        <button
                                            type="button"
                                            class="text-sm font-medium text-red-600 hover:text-red-700"
                                            @click="removeAction(index)"
                                        >
                                            Quitar
                                        </button>
                                    </div>

                                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700">
                                                Proveedor
                                            </label>

                                            <select
                                                v-model="action.provider"
                                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                                                @change="onActionProviderChange(action)"
                                            >
                                                <option value="">Seleccioná un proveedor</option>
                                                <option
                                                    v-for="group in actionCatalog"
                                                    :key="group.provider"
                                                    :value="group.provider"
                                                >
                                                    {{ providerLabels[group.provider] ?? group.provider }}
                                                </option>
                                            </select>
                                        </div>

                                        <div>
                                            <label class="block text-sm font-medium text-gray-700">
                                                Tipo de acción
                                            </label>

                                            <select
                                                v-model="action.type"
                                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                                                :disabled="!action.provider"
                                                @change="onActionTypeChange(action)"
                                            >
                                                <option value="">Seleccioná un tipo</option>
                                                <option
                                                    v-for="type in actionTypesFor(action.provider)"
                                                    :key="type.type"
                                                    :value="type.type"
                                                >
                                                    {{ type.label }}
                                                </option>
                                            </select>
                                        </div>
                                    </div>

                                    <div
                                        v-if="fieldsFor(action.provider, action.type).length"
                                        class="mt-3 space-y-3"
                                    >
                                        <div v-for="field in fieldsFor(action.provider, action.type)" :key="field.name">
                                            <label class="block text-sm font-medium text-gray-700">
                                                {{ field.label }}
                                                <span v-if="field.required" class="text-fuchsia-600">*</span>
                                            </label>

                                            <textarea
                                                v-if="field.type === 'textarea'"
                                                v-model="action.config[field.name]"
                                                rows="3"
                                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                                            ></textarea>

                                            <input
                                                v-else
                                                v-model="action.config[field.name]"
                                                :type="field.type === 'datetime' ? 'datetime-local' : 'text'"
                                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                                            />
                                        </div>
                                    </div>

                                    <p
                                        v-if="form.errors[`actions.${index}.provider`] || form.errors[`actions.${index}.type`]"
                                        class="mt-2 text-sm text-red-600"
                                    >
                                        Completá el proveedor y el tipo de acción.
                                    </p>
                                </div>

                                <button
                                    type="button"
                                    class="mt-4 rounded-md border border-purple-400 px-4 py-2 text-sm font-semibold text-[#581C87] hover:bg-purple-50"
                                    @click="addAction"
                                >
                                    + Agregar acción
                                </button>

                            </div>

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
                                    class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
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
