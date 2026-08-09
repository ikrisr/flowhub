<script setup>
import { computed, watch } from 'vue';

const props = defineProps({
    trigger: {
        type: Object,
        required: true,
    },

    triggerCatalog: {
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
    slack: 'Slack',
    gmail: 'Gmail',
    google_calendar: 'Google Calendar',
    linkedin: 'LinkedIn',
};

/*
 * Proveedores capaces de iniciar automatizaciones
 * mediante eventos.
 */
const eventProviders = computed(() =>
    props.triggerCatalog.map(
        (group) => group.provider
    )
);

/*
 * Catálogo correspondiente al proveedor seleccionado.
 */
const selectedProviderCatalog = computed(() =>
    props.triggerCatalog.find(
        (group) =>
            group.provider === props.trigger.provider
    )
);

/*
 * Eventos disponibles para el proveedor seleccionado.
 */
const availableEvents = computed(() =>
    selectedProviderCatalog.value?.events ?? []
);

/*
 * Evento seleccionado actualmente.
 */
const selectedEvent = computed(() =>
    availableEvents.value.find(
        (event) =>
            event.type === props.trigger.config?.event
    )
);

/*
 * Cuando cambia el tipo de disparador.
 */
watch(
    () => props.trigger.type,
    (type) => {
        if (!props.trigger.config) {
            props.trigger.config = {};
        }

        if (type === 'webhook') {
            /*
             * Si el proveedor actual no puede iniciar
             * automatizaciones, seleccionamos el primero
             * disponible en el catálogo.
             */
            if (
                !eventProviders.value.includes(
                    props.trigger.provider
                )
            ) {
                props.trigger.provider =
                    eventProviders.value[0] ?? '';
            }

            const providerCatalog =
                props.triggerCatalog.find(
                    (group) =>
                        group.provider ===
                        props.trigger.provider
                );

            const events =
                providerCatalog?.events ?? [];

            const currentEventExists =
                events.some(
                    (event) =>
                        event.type ===
                        props.trigger.config.event
                );

            if (!currentEventExists) {
                props.trigger.config.event =
                    events[0]?.type ?? '';
            }
        }

        if (type === 'schedule') {
            props.trigger.provider = '';
            props.trigger.config.event = '';

            if (!props.trigger.config.frequency) {
                props.trigger.config.frequency =
                    'daily';
            }

            if (!props.trigger.config.time) {
                props.trigger.config.time =
                    '08:00';
            }
        }
    },
    { immediate: true }
);

/*
 * Cuando cambia el proveedor del evento,
 * seleccionamos automáticamente un evento válido.
 */
watch(
    () => props.trigger.provider,
    () => {
        if (props.trigger.type !== 'webhook') {
            return;
        }

        const events =
            selectedProviderCatalog.value?.events ?? [];

        const currentEventExists =
            events.some(
                (event) =>
                    event.type ===
                    props.trigger.config.event
            );

        if (!currentEventExists) {
            props.trigger.config.event =
                events[0]?.type ?? '';
        }
    }
);

/*
 * Mantiene limpia la configuración del horario.
 */
watch(
    () => props.trigger.config?.frequency,
    (frequency) => {
        if (!props.trigger.config) {
            return;
        }

        if (frequency === 'hourly') {
            props.trigger.config.time = '';
            props.trigger.config.cron_expression = '';
        }

        if (frequency === 'daily') {
            props.trigger.config.time =
                props.trigger.config.time || '08:00';

            props.trigger.config.cron_expression = '';
        }

        if (frequency === 'custom') {
            props.trigger.config.time = '';
        }
    }
);
</script>

<template>
    <div>
        <h3 class="text-lg font-semibold text-gray-900">
            ¿Cuándo debe iniciar?
        </h3>

        <p class="mb-4 mt-1 text-sm text-gray-500">
            Elegí qué situación iniciará automáticamente
            esta automatización.
        </p>

        <!-- TIPO -->
        <div>
            <label
                for="trigger_type"
                class="block text-sm font-medium text-gray-700"
            >
                Tipo de inicio
            </label>

            <select
                id="trigger_type"
                v-model="trigger.type"
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
            >
                <option value="webhook">
                    Cuando ocurra un evento en un servicio
                </option>

                <option value="schedule">
                    En un horario programado
                </option>
            </select>

            <p
                v-if="errors['trigger.type']"
                class="mt-1 text-sm text-red-600"
            >
                {{ errors['trigger.type'] }}
            </p>
        </div>

        <!-- EVENTO -->
        <div
            v-if="trigger.type === 'webhook'"
            class="mt-5 space-y-4 rounded-lg bg-gray-50 p-4"
        >
            <!-- SERVICIO -->
            <div>
                <label
                    for="webhook_provider"
                    class="block text-sm font-medium text-gray-700"
                >
                    Servicio
                </label>

                <select
                    id="webhook_provider"
                    v-model="trigger.provider"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                >
                    <option value="">
                        Seleccioná un servicio
                    </option>

                    <option
                        v-for="group in triggerCatalog"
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
                    v-if="errors['trigger.provider']"
                    class="mt-1 text-sm text-red-600"
                >
                    {{ errors['trigger.provider'] }}
                </p>
            </div>

            <!-- EVENTO DEL SERVICIO -->
            <div v-if="trigger.provider">
                <label
                    for="provider_event"
                    class="block text-sm font-medium text-gray-700"
                >
                    Evento
                </label>

                <select
                    id="provider_event"
                    v-model="trigger.config.event"
                    class="mt-1 block w-full rounded-md border-gray-300 bg-white shadow-sm"
                    :disabled="availableEvents.length === 1"
                >
                    <option
                        v-for="event in availableEvents"
                        :key="event.type"
                        :value="event.type"
                    >
                        {{ event.label }}
                    </option>
                </select>

                <p
                    v-if="selectedEvent?.description"
                    class="mt-1 text-sm text-gray-500"
                >
                    {{ selectedEvent.description }}
                </p>

                <p
                    v-if="errors['trigger.config.event']"
                    class="mt-1 text-sm text-red-600"
                >
                    {{ errors['trigger.config.event'] }}
                </p>
            </div>

            <div
                class="rounded-md border border-gray-200 bg-white p-3"
            >
                <p class="text-sm text-gray-600">
                    FlowHub generará automáticamente la dirección
                    necesaria para recibir los eventos.
                </p>
            </div>
        </div>

        <!-- PROGRAMADO -->
        <div
            v-if="trigger.type === 'schedule'"
            class="mt-5 space-y-4 rounded-lg bg-gray-50 p-4"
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
                    v-model="trigger.config.frequency"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                >
                    <option value="hourly">
                        Cada hora
                    </option>

                    <option value="daily">
                        Todos los días
                    </option>

                    <option value="custom">
                        Horario personalizado
                    </option>
                </select>

                <p
                    v-if="errors['trigger.config.frequency']"
                    class="mt-1 text-sm text-red-600"
                >
                    {{ errors['trigger.config.frequency'] }}
                </p>
            </div>

            <div
                v-if="trigger.config.frequency === 'hourly'"
                class="rounded-md border border-gray-200 bg-white p-3"
            >
                <p class="text-sm text-gray-600">
                    La automatización se ejecutará automáticamente
                    una vez cada hora.
                </p>
            </div>

            <div
                v-if="trigger.config.frequency === 'daily'"
            >
                <label
                    for="schedule_time"
                    class="block text-sm font-medium text-gray-700"
                >
                    Hora
                </label>

                <input
                    id="schedule_time"
                    v-model="trigger.config.time"
                    type="time"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                />

                <p class="mt-1 text-sm text-gray-500">
                    La automatización se ejecutará todos los días
                    a la hora seleccionada.
                </p>

                <p
                    v-if="errors['trigger.config.time']"
                    class="mt-1 text-sm text-red-600"
                >
                    {{ errors['trigger.config.time'] }}
                </p>
            </div>

            <div
                v-if="trigger.config.frequency === 'custom'"
            >
                <label
                    for="cron_expression"
                    class="block text-sm font-medium text-gray-700"
                >
                    Programación avanzada
                </label>

                <input
                    id="cron_expression"
                    v-model="trigger.config.cron_expression"
                    type="text"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                    placeholder="Ejemplo: 0 8 * * *"
                />

                <p class="mt-1 text-sm text-gray-500">
                    Esta opción permite definir un horario
                    personalizado mediante una expresión Cron.
                </p>

                <p
                    v-if="errors['trigger.config.cron_expression']"
                    class="mt-1 text-sm text-red-600"
                >
                    {{
                        errors[
                            'trigger.config.cron_expression'
                        ]
                    }}
                </p>
            </div>
        </div>
    </div>
</template>
