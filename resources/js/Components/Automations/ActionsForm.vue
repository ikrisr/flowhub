<script setup>
import { computed } from 'vue';
import { availableTriggerFields } from '@/lib/triggerFields';

const props = defineProps({
    actions: {
        type: Array,
        required: true,
    },

    actionCatalog: {
        type: Array,
        required: true,
    },

    trigger: {
        type: Object,
        default: () => ({}),
    },

    errors: {
        type: Object,
        default: () => ({}),
    },
});

const availableFields = computed(() =>
    availableTriggerFields(props.trigger)
);

/*
 * Un campo de acción puede acotar qué datos del disparador tiene
 * sentido ofrecerle (p. ej. "Número de issue" solo el número del
 * issue, "Usuarios a asignar" ninguno). Si no lo declara, se ofrecen
 * todos -así siguen funcionando campos como el cuerpo del mensaje-.
 */
const insertableFieldsFor = (field) => {
    if (!field.insertable_fields) {
        return availableFields.value;
    }

    return availableFields.value.filter((triggerField) =>
        field.insertable_fields.includes(triggerField.value)
    );
};

/*
 * Marcador {{trigger.campo}} que TemplateResolver reemplaza por el
 * valor real del disparador al ejecutar la automatización. El usuario
 * nunca lo ve ni lo escribe: en el textarea se muestra como
 * [Repositorio], y solo por dentro (lo que viaja a config y al
 * backend) queda como {{trigger.repository.full_name}}.
 */
const rawToken = (triggerField) => `{{trigger.${triggerField.value}}}`;
const friendlyToken = (triggerField) => `[${triggerField.label}]`;

const toFriendlyText = (value, fields) =>
    fields.reduce(
        (text, field) =>
            text.split(rawToken(field)).join(friendlyToken(field)),
        value ?? ''
    );

const toRawText = (value, fields) =>
    fields.reduce(
        (text, field) =>
            text.split(friendlyToken(field)).join(rawToken(field)),
        value ?? ''
    );

const hasToken = (action, actionField, triggerField) =>
    (action.config[actionField.name] ?? '').includes(
        rawToken(triggerField)
    );

const toggleToken = (action, actionField, triggerField, checked) => {
    const current = action.config[actionField.name] ?? '';
    const token = rawToken(triggerField);

    if (checked) {
        action.config[actionField.name] = current
            ? `${current} ${token}`
            : token;

        return;
    }

    action.config[actionField.name] = current
        .split(token)
        .join('')
        .replace(/ {2,}/g, ' ')
        .trim();
};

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

/*
 * Los campos "auto_fill" (con un único dato del disparador ,
 * p. ej. "Número de issue") se completan solos apenas se elige la
 * acción y quedan bloqueados.
 */
const resetConfig = (action) => {
    action.config = {};

    actionFields(action.provider, action.type).forEach((field) => {
        if (!field.auto_fill || field.insertable_fields?.length !== 1) {
            return;
        }

        const triggerField = availableFields.value.find(
            (candidate) =>
                candidate.value === field.insertable_fields[0]
        );

        if (triggerField) {
            action.config[field.name] = rawToken(triggerField);
        }
    });
};

/*
 * El campo "to" de Gmail  guarda un array, uno por
 * destinatario.
 */
const recipientsList = (action, field) => {
    const raw = action.config[field.name];

    if (Array.isArray(raw)) {
        return raw.length > 0 ? raw : [''];
    }

    if (typeof raw === 'string' && raw.trim() !== '') {
        return raw.split(',').map((email) => email.trim());
    }

    return [''];
};

const setRecipient = (action, field, index, value) => {
    const list = [...recipientsList(action, field)];
    list[index] = value;
    action.config[field.name] = list;
};

const addRecipient = (action, field) => {
    action.config[field.name] = [
        ...recipientsList(action, field),
        '',
    ];
};

const removeRecipient = (action, field, index) => {
    const list = recipientsList(action, field);

    if (list.length <= 1) {
        action.config[field.name] = [''];
        return;
    }

    action.config[field.name] = list.filter(
        (_, i) => i !== index
    );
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
                                :value="
                                    toFriendlyText(
                                        action.config[field.name],
                                        availableFields
                                    )
                                "
                                rows="3"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                                @input="
                                    action.config[field.name] =
                                        toRawText(
                                            $event.target.value,
                                            availableFields
                                        )
                                "
                            ></textarea>

                            <div
                                v-else-if="field.type === 'email_list'"
                                class="mt-1 space-y-2"
                            >
                                <div
                                    v-for="(recipient, rIndex) in recipientsList(
                                        action,
                                        field
                                    )"
                                    :key="rIndex"
                                    class="flex gap-2"
                                >
                                    <input
                                        :value="recipient"
                                        type="email"
                                        placeholder="correo@ejemplo.com"
                                        class="block w-full rounded-md border-gray-300 shadow-sm"
                                        @input="
                                            setRecipient(
                                                action,
                                                field,
                                                rIndex,
                                                $event.target.value
                                            )
                                        "
                                    />

                                    <button
                                        v-if="
                                            recipientsList(
                                                action,
                                                field
                                            ).length > 1
                                        "
                                        type="button"
                                        class="shrink-0 rounded-md border border-gray-200 px-3 text-sm font-medium text-red-600 hover:bg-red-50"
                                        @click="
                                            removeRecipient(
                                                action,
                                                field,
                                                rIndex
                                            )
                                        "
                                    >
                                        Quitar
                                    </button>
                                </div>

                                <button
                                    type="button"
                                    class="text-sm font-medium text-[#581C87] hover:text-[#6b21a8]"
                                    @click="addRecipient(action, field)"
                                >
                                    + Agregar destinatario
                                </button>
                            </div>

                            <input
                                v-else-if="field.type === 'datetime'"
                                v-model="
                                    action.config[field.name]
                                "
                                type="datetime-local"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                            />

                            <!-- CAMPO AUTOCOMPLETADO Y BLOQUEADO -->
                            <div v-else-if="field.auto_fill" class="mt-1">
                                <input
                                    :value="
                                        toFriendlyText(
                                            action.config[field.name],
                                            availableFields
                                        )
                                    "
                                    type="text"
                                    disabled
                                    class="block w-full rounded-md border-gray-200 bg-gray-100 text-gray-500 shadow-sm"
                                />

                                <p class="mt-1 text-xs text-gray-500">
                                    Se completa solo con el dato del disparador.
                                </p>
                            </div>

                            <input
                                v-else
                                :value="
                                    toFriendlyText(
                                        action.config[field.name],
                                        availableFields
                                    )
                                "
                                type="text"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                                @input="
                                    action.config[field.name] =
                                        toRawText(
                                            $event.target.value,
                                            availableFields
                                        )
                                "
                            />

                            <!-- INSERTAR DATOS DEL DISPARADOR -->
                            <div
                                v-if="
                                    !field.auto_fill &&
                                    insertableFieldsFor(field).length > 0 &&
                                    (field.type === 'textarea' ||
                                        field.type === 'text' ||
                                        !field.type)
                                "
                                class="mt-2 rounded-lg border border-gray-100 bg-gray-50 p-3"
                            >
                                <p class="text-xs font-medium text-gray-600">
                                    Agregar datos del disparador
                                </p>

                                <div class="mt-1.5 flex flex-wrap gap-x-4 gap-y-1.5">
                                    <label
                                        v-for="triggerField in insertableFieldsFor(field)"
                                        :key="triggerField.value"
                                        class="flex items-center gap-1.5 text-xs text-gray-600"
                                    >
                                        <input
                                            type="checkbox"
                                            class="rounded border-gray-300 text-[#581C87] shadow-sm focus:ring-[#581C87]"
                                            :checked="
                                                hasToken(
                                                    action,
                                                    field,
                                                    triggerField
                                                )
                                            "
                                            @change="
                                                toggleToken(
                                                    action,
                                                    field,
                                                    triggerField,
                                                    $event.target.checked
                                                )
                                            "
                                        />
                                        {{ triggerField.label }}
                                    </label>
                                </div>
                            </div>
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
