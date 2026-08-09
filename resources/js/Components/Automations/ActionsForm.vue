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

const actionTypesFor = (provider) =>
    props.actionCatalog.find(
        (group) => group.provider === provider
    )?.actions ?? [];

const selectedAction = (provider, type) =>
    actionTypesFor(provider).find(
        (action) => action.type === type
    );

const fieldsFor = (provider, type) =>
    selectedAction(provider, type)?.fields ?? [];

const descriptionFor = (provider, type) =>
    selectedAction(provider, type)?.description ?? '';

const addAction = () => {
    props.actions.push({
        provider: '',
        type: '',
        config: {},
    });
};

const removeAction = (index) => {
    /*
     * Toda automatización debe conservar
     * al menos una acción.
     */
    if (props.actions.length <= 1) {
        return;
    }

    props.actions.splice(index, 1);
};

const onActionProviderChange = (action) => {
    action.type = '';
    action.config = {};
};

const onActionTypeChange = (action) => {
    action.config = {};
};
</script>

<template>
    <div class="mt-8 border-t pt-6">

        <div>
            <h3 class="text-lg font-semibold text-gray-900">
                Entonces...
            </h3>

            <p class="mt-1 text-sm text-gray-500">
                Elegí qué debe hacer FlowHub cuando se active
                la automatización.
            </p>

            <p class="mt-1 text-sm font-medium text-gray-600">
                Debés configurar al menos una acción.
            </p>
        </div>

        <!-- Error general -->
        <p
            v-if="errors.actions"
            class="mt-3 text-sm text-red-600"
        >
            {{ errors.actions }}
        </p>

        <!-- ACCIONES -->
        <div
            v-for="(action, index) in actions"
            :key="index"
            class="mt-4 rounded-lg border border-gray-200 p-4"
        >
            <div class="flex items-center justify-between">
                <span class="text-sm font-semibold text-gray-700">
                    Acción {{ index + 1 }}
                </span>

                <button
                    v-if="actions.length > 1"
                    type="button"
                    class="text-sm font-medium text-red-600 hover:text-red-700"
                    @click="removeAction(index)"
                >
                    Quitar
                </button>
            </div>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">

                <!-- SERVICIO -->
                <div>
                    <label
                        class="block text-sm font-medium text-gray-700"
                    >
                        Servicio
                    </label>

                    <select
                        v-model="action.provider"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                        @change="onActionProviderChange(action)"
                    >
                        <option value="">
                            Seleccioná un servicio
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
                        Seleccioná un servicio.
                    </p>
                </div>

                <!-- ACCIÓN -->
                <div>
                    <label
                        class="block text-sm font-medium text-gray-700"
                    >
                        Acción
                    </label>

                    <select
                        v-model="action.type"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                        :disabled="!action.provider"
                        @change="onActionTypeChange(action)"
                    >
                        <option value="">
                            Seleccioná qué querés hacer
                        </option>

                        <option
                            v-for="type in actionTypesFor(action.provider)"
                            :key="type.type"
                            :value="type.type"
                        >
                            {{ type.label }}
                        </option>
                    </select>

                    <p
                        v-if="errors[`actions.${index}.type`]"
                        class="mt-1 text-sm text-red-600"
                    >
                        Seleccioná una acción.
                    </p>
                </div>
            </div>

            <!-- DESCRIPCIÓN -->
            <div
                v-if="descriptionFor(action.provider, action.type)"
                class="mt-3 rounded-md bg-gray-50 p-3"
            >
                <p class="text-sm text-gray-600">
                    {{
                        descriptionFor(
                            action.provider,
                            action.type
                        )
                    }}
                </p>
            </div>

            <!-- CAMPOS DE LA ACCIÓN -->
            <div
                v-if="fieldsFor(action.provider, action.type).length"
                class="mt-4 space-y-4"
            >
                <div
                    v-for="field in fieldsFor(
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
                        v-model="action.config[field.name]"
                        rows="3"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                    ></textarea>

                    <input
                        v-else
                        v-model="action.config[field.name]"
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

        <!-- Solo debería aparecer para automatizaciones antiguas -->
        <div
            v-if="actions.length === 0"
            class="mt-4 rounded-md border border-red-200 bg-red-50 p-4"
        >
            <p class="text-sm text-red-700">
                Esta automatización necesita al menos una acción.
            </p>
        </div>

        <button
            type="button"
            class="mt-4 rounded-md border border-purple-400 px-4 py-2 text-sm font-semibold text-[#581C87] hover:bg-purple-50"
            @click="addAction"
        >
            + Agregar otra acción
        </button>

    </div>
</template>
