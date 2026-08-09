<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    automation: {
        type: Object,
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

const operatorLabels = {
    equals: 'es igual a',
    not_equals: 'no es igual a',
    contains: 'contiene',
};

// Mismas rutas que ofrece ConditionsForm.vue para GitHub, pero en texto
// legible — esta vista es de solo lectura, no reutiliza el formulario.
const conditionFieldLabels = {
    'issue.title': 'Título del issue',
    'issue.body': 'Descripción del issue',
    'sender.login': 'Usuario que abrió el issue',
    'repository.full_name': 'Repositorio',
};

const providerLabel = (provider) => providerLabels[provider] ?? provider;
const operatorLabel = (operator) => operatorLabels[operator] ?? operator;
const conditionFieldLabel = (field) => conditionFieldLabels[field] ?? field;

const actionDefinition = (provider, type) =>
    props.actionCatalog
        .find((group) => group.provider === provider)
        ?.actions?.find((action) => action.type === type);

const actionLabel = (provider, type) =>
    actionDefinition(provider, type)?.label ?? type;

const actionFieldLabel = (provider, type, key) =>
    actionDefinition(provider, type)?.fields
        ?.find((field) => field.name === key)?.label ?? key;
</script>

<template>
    <Head :title="automation.name" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-3xl font-semibold leading-tight text-[#581C87]">
                Detalle de automatización
            </h2>
        </template>

        <div class="pb-12 pt-4">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">

                <div class="overflow-hidden bg-white p-6 shadow-sm sm:rounded-lg">

                    <div class="mb-6 flex items-start justify-between">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">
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
                        <h4 class="font-semibold text-[#581C87]">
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
                        <h4 class="font-semibold text-[#581C87]">
                            Condiciones
                        </h4>

                        <p
                            v-if="automation.conditions.length === 0"
                            class="mt-2 text-sm text-gray-600"
                        >
                            Sin condiciones — la automatización continúa siempre.
                        </p>

                        <ul v-else class="mt-3 space-y-2">
                            <li
                                v-for="condition in automation.conditions"
                                :key="condition.id"
                                class="rounded-md bg-gray-50 p-3 text-sm text-gray-700"
                            >
                                <span class="font-medium text-gray-900">
                                    {{ conditionFieldLabel(condition.field) }}
                                </span>
                                {{ operatorLabel(condition.operator) }}
                                <span class="rounded bg-white px-1.5 py-0.5 font-medium text-[#581C87]">
                                    {{ condition.value }}
                                </span>
                            </li>
                        </ul>
                    </div>

                    <div class="border-t py-5">
                        <h4 class="font-semibold text-[#581C87]">
                            Acciones
                        </h4>

                        <p
                            v-if="automation.actions.length === 0"
                            class="mt-2 text-sm text-gray-600"
                        >
                            Sin acciones configuradas.
                        </p>

                        <ol v-else class="mt-3 space-y-3">
                            <li
                                v-for="(action, index) in automation.actions"
                                :key="action.id"
                                class="rounded-md bg-gray-50 p-4"
                            >
                                <p class="text-sm font-semibold text-gray-900">
                                    {{ index + 1 }}.
                                    {{ providerLabel(action.provider) }}
                                    · {{ actionLabel(action.provider, action.type) }}
                                </p>

                                <dl class="mt-2 space-y-1 border-t border-gray-200 pt-2 text-sm">
                                    <div
                                        v-for="(value, key) in action.config"
                                        :key="key"
                                        class="flex gap-1.5"
                                    >
                                        <dt class="shrink-0 text-gray-500">
                                            {{ actionFieldLabel(action.provider, action.type, key) }}:
                                        </dt>
                                        <dd class="text-gray-700">{{ value }}</dd>
                                    </div>
                                </dl>
                            </li>
                        </ol>
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <Link
                            href="/automations"
                            class="rounded-md border border-purple-400 px-4 py-2 text-sm font-semibold text-[#581C87] transition-colors duration-200 hover:bg-[#581C87] hover:text-white"
                        >
                            Volver
                        </Link>

                        <Link
                            :href="`/automations/${automation.id}/edit`"
                            class="rounded-md border border-purple-400 bg-[#581C87] px-4 py-2 text-sm font-semibold text-white transition-colors duration-200 hover:bg-white hover:text-[#581C87]"
                        >
                            Editar
                        </Link>
                    </div>

                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
