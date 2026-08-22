<script setup>
const props = defineProps({
    actions: {
        type: Array,
        required: true,
    },

    actionCatalog: {
        type: Array,
        required: true,
    },

    errors: {
        type: Object,
        default: () => ({}),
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

const providerActions = (provider) => {
    return props.actionCatalog.find(
        (group) => group.provider === provider
    )?.actions ?? [];
};

const selectedAction = (provider, type) => {
    return providerActions(provider).find(
        (action) => action.type === type
    );
};

const actionFields = (provider, type) => {
    return selectedAction(provider, type)?.fields ?? [];
};

const actionDescription = (provider, type) => {
    return selectedAction(provider, type)?.description ?? '';
};

const addAction = () => {
    props.actions.push({
        provider: '',
        type: '',
        config: {},
    });
};

const removeAction = (index) => {
    if (props.actions.length <= 1) {
        return;
    }

    props.actions.splice(index, 1);
};

const resetAction = (action) => {
    action.type = '';
    action.config = {};
};

const resetConfig = (action) => {
    action.config = {};
};
</script>

<template>
    <div class="mt-8 border-t border-gray-200 pt-7">
        <!-- ENCABEZADO -->
        <div class="flex items-start gap-3">
            <div
                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-purple-100 font-semibold text-[#581C87]"
            >
                3
            </div>

            <div>
                <h3 class="text-lg font-semibold text-gray-900">
                    Elegí qué querés que haga FlowHub
                </h3>

                <p class="mt-1 text-sm text-gray-500">
                    Agregá una o varias acciones. FlowHub las ejecutará
                    en el orden en que aparecen.
                </p>
            </div>
        </div>

        <p
            v-if="errors.actions"
            class="mt-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700"
        >
            {{ errors.actions }}
        </p>

        <!-- LISTA DE ACCIONES -->
        <div class="mt-5 space-y-4">
            <div
                v-for="(action, index) in actions"
                :key="index"
                class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm"
            >
                <!-- CABECERA -->
                <div
                    class="flex items-start justify-between gap-4"
                >
                    <div>
                        <p class="font-semibold text-gray-900">
                            Acción {{ index + 1 }}
                        </p>

                        <p class="mt-0.5 text-xs text-gray-500">
                            Elegí una aplicación y qué querés que haga.
                        </p>
                    </div>

                    <button
                        v-if="actions.length > 1"
                        type="button"
                        class="text-sm font-medium text-red-600 hover:text-red-700"
                        @click="removeAction(index)"
                    >
                        Quitar
                    </button>
                </div>

                <!-- APLICACIÓN + ACCIÓN -->
                <div class="mt-5 grid gap-4 md:grid-cols-2">
                    <!-- APLICACIÓN -->
                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700"
                        >
                            Aplicación
                        </label>

                        <select
                            v-model="action.provider"
                            class="mt-1 block w-full rounded-md border-gray-300 bg-white shadow-sm"
                            @change="resetAction(action)"
                        >
                            <option value="">
                                Seleccioná una aplicación
                            </option>

                            <option
                                v-for="group in actionCatalog"
                                :key="group.provider"
                                :value="group.provider"
                            >
                                {{
                                    providerLabels[group.provider]
                                        ?? group.provider
                                }}
                            </option>
                        </select>

                        <p
                            v-if="errors[`actions.${index}.provider`]"
                            class="mt-1 text-sm text-red-600"
                        >
                            Seleccioná una aplicación.
                        </p>
                    </div>

                    <!-- QUÉ HACER -->
                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700"
                        >
                            ¿Qué querés que haga?
                        </label>

                        <select
                            v-model="action.type"
                            class="mt-1 block w-full rounded-md border-gray-300 bg-white shadow-sm"
                            :disabled="!action.provider"
                            @change="resetConfig(action)"
                        >
                            <option value="">
                                Seleccioná una acción
                            </option>

                            <option
                                v-for="availableAction in providerActions(
                                    action.provider
                                )"
                                :key="availableAction.type"
                                :value="availableAction.type"
                            >
                                {{ availableAction.label }}
                            </option>
                        </select>

                        <p
                            v-if="errors[`actions.${index}.type`]"
                            class="mt-1 text-sm text-red-600"
                        >
                            Seleccioná qué querés que haga FlowHub.
                        </p>
                    </div>
                </div>

                <!-- DESCRIPCIÓN -->
                <div
                    v-if="
                        actionDescription(
                            action.provider,
                            action.type
                        )
                    "
                    class="mt-4 rounded-lg border border-purple-100 bg-purple-50 p-4"
                >
                    <p class="text-sm text-gray-600">
                        {{
                            actionDescription(
                                action.provider,
                                action.type
                            )
                        }}
                    </p>
                </div>

                <!-- CONFIGURACIÓN -->
                <div
                    v-if="
                        actionFields(
                            action.provider,
                            action.type
                        ).length
                    "
                    class="mt-5 border-t border-gray-100 pt-5"
                >
                    <div>
                        <p class="font-medium text-gray-800">
                            Completá los datos necesarios
                        </p>

                        <p class="mt-1 text-sm text-gray-500">
                            Estos datos le indican a FlowHub cómo debe
                            realizar esta acción.
                        </p>
                    </div>

                    <div class="mt-4 space-y-4">
                        <div
                            v-for="field in actionFields(
                                action.provider,
                                action.type
                            )"
                            :key="field.name"
                        >
                            <label
                                class="block text-sm font-medium text-gray-700"
                            >
                                {{ field.label }}

                                <span
                                    v-if="field.required"
                                    class="text-red-600"
                                >
                                    *
                                </span>
                            </label>

                            <textarea
                                v-if="field.type === 'textarea'"
                                v-model="
                                    action.config[field.name]
                                "
                                rows="3"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                            ></textarea>

                            <input
                                v-else
                                v-model="
                                    action.config[field.name]
                                "
                                :type="
                                    field.type === 'datetime'
                                        ? 'datetime-local'
                                        : 'text'
                                "
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                            />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- SIN ACCIONES -->
        <div
            v-if="actions.length === 0"
            class="mt-5 rounded-xl border border-red-200 bg-red-50 p-5"
        >
            <p class="font-medium text-red-700">
                Falta agregar una acción
            </p>

            <p class="mt-1 text-sm text-red-600">
                Toda automatización necesita al menos una acción
                para saber qué debe hacer.
            </p>
        </div>

        <!-- AGREGAR OTRA -->
        <button
            type="button"
            class="mt-4 rounded-lg border border-purple-300 bg-white px-4 py-2 text-sm font-semibold text-[#581C87] transition hover:bg-purple-50"
            @click="addAction"
        >
            + Agregar otra acción
        </button>
    </div>
</template>
