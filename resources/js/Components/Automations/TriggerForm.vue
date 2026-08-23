<script setup>
import { computed, ref, watch } from 'vue';
import {
    WEEKDAYS,
    CUSTOM_SCHEDULE_PRESETS,
    buildWeeklyCron,
    parseWeeklyCron,
    describeWeeklySchedule,
    findSchedulePreset,
} from '@/lib/schedulePresets';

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

const eventProviders = computed(() =>
    props.triggerCatalog.map(
        (group) => group.provider
    )
);

const selectedProviderCatalog = computed(() =>
    props.triggerCatalog.find(
        (group) =>
            group.provider === props.trigger.provider
    )
);

const availableEvents = computed(() =>
    selectedProviderCatalog.value?.events ?? []
);

const selectedEvent = computed(() =>
    availableEvents.value.find(
        (event) =>
            event.type === props.trigger.config?.event
    )
);

const selectTriggerType = (type) => {
    props.trigger.type = type;
};

/*
 * ===========================================================
 * Horario personalizado (custom): tiene dos modos.
 *
 * - "weekly" (por defecto): selector de días + hora.
 * - "advanced": una lista de programaciones frecuentes ya
 *   armadas (sin escribir cron a mano).
 *
 * En ambos casos seguimos guardando trigger.config.cron_
 * expression como texto cron por dentro (ver lib/schedule
 * Presets.js), que es lo que ya sabe leer el backend, pero el
 * usuario nunca lo escribe.
 * ===========================================================
 */

const customMode = ref('weekly');
const selectedDays = ref([1]);
const weeklyTime = ref('08:00');

const toggleWeekday = (value) => {
    selectedDays.value = selectedDays.value.includes(value)
        ? selectedDays.value.filter((day) => day !== value)
        : [...selectedDays.value, value];
};

const weeklyDescription = computed(() =>
    describeWeeklySchedule(selectedDays.value, weeklyTime.value)
);

const selectedPreset = computed(() =>
    findSchedulePreset(props.trigger.config?.cron_expression)
);

const selectPreset = (key) => {
    const preset = CUSTOM_SCHEDULE_PRESETS.find(
        (item) => item.key === key
    );

    if (preset) {
        props.trigger.config.cron_expression = preset.cron;
    }
};

const customDescription = computed(() =>
    customMode.value === 'weekly'
        ? weeklyDescription.value
        : (selectedPreset.value?.description ?? null)
);

const switchCustomMode = (mode) => {
    customMode.value = mode;

    if (mode === 'weekly') {
        props.trigger.config.cron_expression = buildWeeklyCron(
            selectedDays.value,
            weeklyTime.value
        );
    }

    if (mode === 'advanced' && !selectedPreset.value) {
        props.trigger.config.cron_expression =
            CUSTOM_SCHEDULE_PRESETS[0].cron;
    }
};

watch([selectedDays, weeklyTime], () => {
    if (customMode.value !== 'weekly') {
        return;
    }

    props.trigger.config.cron_expression = buildWeeklyCron(
        selectedDays.value,
        weeklyTime.value
    );
});

const initCustomSchedule = () => {
    const expression = props.trigger.config.cron_expression || '';
    const parsedWeekly = parseWeeklyCron(expression);

    if (parsedWeekly) {
        customMode.value = 'weekly';
        selectedDays.value = parsedWeekly.days;
        weeklyTime.value = parsedWeekly.time;

        return;
    }

    if (findSchedulePreset(expression)) {
        customMode.value = 'advanced';

        return;
    }

    customMode.value = 'weekly';
    selectedDays.value = [1];
    weeklyTime.value = '08:00';
    props.trigger.config.cron_expression = buildWeeklyCron(
        selectedDays.value,
        weeklyTime.value
    );
};

watch(
    () => props.trigger.type,
    (type) => {
        if (!props.trigger.config) {
            props.trigger.config = {};
        }

        if (type === 'webhook') {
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

            props.trigger.config.frequency = '';
            props.trigger.config.time = '';
            props.trigger.config.cron_expression = '';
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

        if (type === 'mcp') {
            props.trigger.provider = '';
            props.trigger.config.event = '';
            props.trigger.config.frequency = '';
            props.trigger.config.time = '';
            props.trigger.config.cron_expression = '';
        }
    },
    { immediate: true }
);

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
            initCustomSchedule();
        }
    },
    { immediate: true }
);
</script>

<template>
    <div>
        <!-- ENCABEZADO -->
        <div>
            <h3 class="text-lg font-semibold text-gray-900">
                ¿Cuándo debe iniciar?
            </h3>

            <p class="mt-1 text-sm text-gray-500">
                Elegí cómo querés que se active esta automatización.
            </p>
        </div>

        <!-- FORMAS DE INICIO -->
        <div class="mt-5 grid gap-3 md:grid-cols-3">
            <!-- APP -->
            <button
                type="button"
                class="rounded-xl border p-4 text-left transition"
                :class="
                    trigger.type === 'webhook'
                        ? 'border-purple-500 bg-purple-50 ring-1 ring-purple-500'
                        : 'border-gray-200 bg-white hover:border-purple-300 hover:bg-purple-50'
                "
                @click="selectTriggerType('webhook')"
            >
                <div
                    class="flex h-10 w-10 items-center justify-center rounded-lg bg-purple-100 font-bold text-[#581C87]"
                >
                    1
                </div>

                <p class="mt-3 font-semibold text-gray-900">
                    Cuando pase algo en una app
                </p>

                <p class="mt-1 text-sm text-gray-500">
                    Por ejemplo, cuando se cree un issue o llegue un evento.
                </p>

                <p
                    v-if="trigger.type === 'webhook'"
                    class="mt-3 text-xs font-semibold text-[#581C87]"
                >
                    Seleccionado
                </p>
            </button>

            <!-- HORARIO -->
            <button
                type="button"
                class="rounded-xl border p-4 text-left transition"
                :class="
                    trigger.type === 'schedule'
                        ? 'border-purple-500 bg-purple-50 ring-1 ring-purple-500'
                        : 'border-gray-200 bg-white hover:border-purple-300 hover:bg-purple-50'
                "
                @click="selectTriggerType('schedule')"
            >
                <div
                    class="flex h-10 w-10 items-center justify-center rounded-lg bg-purple-100 font-bold text-[#581C87]"
                >
                    2
                </div>

                <p class="mt-3 font-semibold text-gray-900">
                    En un horario
                </p>

                <p class="mt-1 text-sm text-gray-500">
                    Ejecutala cada hora, todos los días o con un horario personalizado.
                </p>

                <p
                    v-if="trigger.type === 'schedule'"
                    class="mt-3 text-xs font-semibold text-[#581C87]"
                >
                    Seleccionado
                </p>
            </button>

            <!-- MCP -->
            <button
                type="button"
                class="rounded-xl border p-4 text-left transition"
                :class="
                    trigger.type === 'mcp'
                        ? 'border-purple-500 bg-purple-50 ring-1 ring-purple-500'
                        : 'border-gray-200 bg-white hover:border-purple-300 hover:bg-purple-50'
                "
                @click="selectTriggerType('mcp')"
            >
                <div
                    class="flex h-10 w-10 items-center justify-center rounded-lg bg-purple-100 font-bold text-[#581C87]"
                >
                    3
                </div>

                <div class="mt-3 flex items-center gap-2">
                    <p class="font-semibold text-gray-900">
                        Desde una app externa
                    </p>

                    <span
                        class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-500"
                    >
                        MCP
                    </span>
                </div>

                <p class="mt-1 text-sm text-gray-500">
                    Permití que otra herramienta o asistente active FlowHub.
                </p>

                <p
                    v-if="trigger.type === 'mcp'"
                    class="mt-3 text-xs font-semibold text-[#581C87]"
                >
                    Seleccionado
                </p>
            </button>
        </div>

        <p
            v-if="errors['trigger.type']"
            class="mt-2 text-sm text-red-600"
        >
            {{ errors['trigger.type'] }}
        </p>

        <!-- ======================================= -->
        <!-- EVENTO EN UNA APP -->
        <!-- ======================================= -->

        <div
            v-if="trigger.type === 'webhook'"
            class="mt-5 rounded-xl border border-gray-200 bg-gray-50 p-5"
        >
            <div>
                <h4 class="font-semibold text-gray-900">
                    Elegí qué evento iniciará la automatización
                </h4>

                <p class="mt-1 text-sm text-gray-500">
                    Primero seleccioná la aplicación y después qué debe pasar en ella.
                </p>
            </div>

            <div class="mt-5 grid gap-4 md:grid-cols-2">
                <!-- APLICACIÓN -->
                <div>
                    <label
                        for="webhook_provider"
                        class="block text-sm font-medium text-gray-700"
                    >
                        Aplicación
                    </label>

                    <select
                        id="webhook_provider"
                        v-model="trigger.provider"
                        class="mt-1 block w-full rounded-md border-gray-300 bg-white shadow-sm"
                    >
                        <option value="">
                            Seleccioná una aplicación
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

                <!-- EVENTO -->
                <div>
                    <label
                        for="provider_event"
                        class="block text-sm font-medium text-gray-700"
                    >
                        ¿Qué debe pasar?
                    </label>

                    <select
                        id="provider_event"
                        v-model="trigger.config.event"
                        class="mt-1 block w-full rounded-md border-gray-300 bg-white shadow-sm"
                        :disabled="
                            !trigger.provider ||
                            availableEvents.length === 1
                        "
                    >
                        <option
                            v-if="!trigger.provider"
                            value=""
                        >
                            Primero elegí una aplicación
                        </option>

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
            </div>

            <div
                class="mt-4 rounded-lg border border-purple-100 bg-white p-4"
            >
                <p class="text-sm text-gray-600">
                    FlowHub preparará automáticamente la conexión necesaria para recibir este evento.
                </p>
            </div>
        </div>

        <!-- ======================================= -->
        <!-- HORARIO -->
        <!-- ======================================= -->

        <div
            v-if="trigger.type === 'schedule'"
            class="mt-5 rounded-xl border border-gray-200 bg-gray-50 p-5"
        >
            <div>
                <h4 class="font-semibold text-gray-900">
                    Elegí cuándo debe ejecutarse
                </h4>

                <p class="mt-1 text-sm text-gray-500">
                    FlowHub iniciará esta automatización automáticamente según el horario que definás.
                </p>
            </div>

            <div class="mt-5">
                <label
                    for="frequency"
                    class="block text-sm font-medium text-gray-700"
                >
                    Frecuencia
                </label>

                <select
                    id="frequency"
                    v-model="trigger.config.frequency"
                    class="mt-1 block w-full rounded-md border-gray-300 bg-white shadow-sm"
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
                class="mt-4 rounded-lg border border-purple-100 bg-white p-4"
            >
                <p class="text-sm text-gray-600">
                    Se ejecutará automáticamente una vez cada hora.
                </p>
            </div>

            <div
                v-if="trigger.config.frequency === 'daily'"
                class="mt-4"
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
                    class="mt-1 block w-full rounded-md border-gray-300 bg-white shadow-sm"
                />

                <p class="mt-1 text-sm text-gray-500">
                    Se ejecutará todos los días a esta hora.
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
                class="mt-4"
            >
                <!-- SELECTOR DE MODO -->
                <div class="inline-flex rounded-lg border border-gray-200 bg-white p-1">
                    <button
                        type="button"
                        class="rounded-md px-3 py-1.5 text-sm font-medium transition"
                        :class="
                            customMode === 'weekly'
                                ? 'bg-purple-100 text-[#581C87]'
                                : 'text-gray-500 hover:text-gray-700'
                        "
                        @click="switchCustomMode('weekly')"
                    >
                        Días y hora
                    </button>

                    <button
                        type="button"
                        class="rounded-md px-3 py-1.5 text-sm font-medium transition"
                        :class="
                            customMode === 'advanced'
                                ? 'bg-purple-100 text-[#581C87]'
                                : 'text-gray-500 hover:text-gray-700'
                        "
                        @click="switchCustomMode('advanced')"
                    >
                        Avanzado
                    </button>
                </div>

                <!-- MODO: DÍAS Y HORA -->
                <div v-if="customMode === 'weekly'" class="mt-4">
                    <p class="text-sm font-medium text-gray-700">
                        ¿Qué días?
                    </p>

                    <div class="mt-2 flex flex-wrap gap-2">
                        <button
                            v-for="day in WEEKDAYS"
                            :key="day.value"
                            type="button"
                            class="h-10 w-12 rounded-lg border text-sm font-semibold transition"
                            :class="
                                selectedDays.includes(day.value)
                                    ? 'border-purple-500 bg-purple-100 text-[#581C87]'
                                    : 'border-gray-200 bg-white text-gray-500 hover:border-purple-300'
                            "
                            @click="toggleWeekday(day.value)"
                        >
                            {{ day.label }}
                        </button>
                    </div>

                    <p
                        v-if="selectedDays.length === 0"
                        class="mt-2 text-sm text-red-600"
                    >
                        Elegí al menos un día.
                    </p>

                    <div class="mt-4">
                        <label
                            for="weekly_time"
                            class="block text-sm font-medium text-gray-700"
                        >
                            Hora
                        </label>

                        <input
                            id="weekly_time"
                            v-model="weeklyTime"
                            type="time"
                            class="mt-1 block w-full rounded-md border-gray-300 bg-white shadow-sm md:w-48"
                        />
                    </div>
                </div>

                <!-- MODO: AVANZADO -->
                <div v-else class="mt-4">
                    <p class="text-sm font-medium text-gray-700">
                        Programaciones frecuentes
                    </p>

                    <div class="mt-2 grid gap-2 sm:grid-cols-2">
                        <button
                            v-for="preset in CUSTOM_SCHEDULE_PRESETS"
                            :key="preset.key"
                            type="button"
                            class="rounded-lg border px-4 py-2.5 text-left text-sm font-medium transition"
                            :class="
                                selectedPreset?.key === preset.key
                                    ? 'border-purple-500 bg-purple-100 text-[#581C87]'
                                    : 'border-gray-200 bg-white text-gray-600 hover:border-purple-300 hover:bg-purple-50'
                            "
                            @click="selectPreset(preset.key)"
                        >
                            {{ preset.label }}
                        </button>
                    </div>
                </div>

                <p
                    v-if="errors['trigger.config.cron_expression']"
                    class="mt-2 text-sm text-red-600"
                >
                    {{
                        errors[
                            'trigger.config.cron_expression'
                        ]
                    }}
                </p>

                <!-- VISTA PREVIA -->
                <div
                    v-if="customDescription"
                    class="mt-4 rounded-lg border border-purple-100 bg-white p-4"
                >
                    <p class="text-sm text-gray-600">
                        <span class="font-semibold text-[#581C87]">Se ejecutará</span>
                        {{ customDescription }}.
                    </p>
                </div>
            </div>
        </div>

        <!-- ======================================= -->
        <!-- APP EXTERNA / MCP -->
        <!-- ======================================= -->

        <div
            v-if="trigger.type === 'mcp'"
            class="mt-5 rounded-xl border border-purple-100 bg-purple-50 p-5"
        >
            <div class="flex items-start gap-4">
                <div
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white font-semibold text-[#581C87]"
                >
                    ✓
                </div>

                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h4 class="font-semibold text-gray-900">
                            Activación desde una herramienta externa
                        </h4>

                        <span
                            class="rounded-full bg-white px-2 py-0.5 text-xs font-medium text-gray-500"
                        >
                            Compatible con MCP
                        </span>
                    </div>

                    <p class="mt-2 text-sm text-gray-600">
                        Otra herramienta o asistente conectado con FlowHub podrá iniciar esta automatización por vos.
                    </p>
                </div>
            </div>

            <div
                class="mt-5 grid gap-3 md:grid-cols-2"
            >
                <div
                    class="rounded-lg border border-purple-100 bg-white p-4"
                >
                    <p class="text-sm font-semibold text-gray-800">
                        1. Guardá la automatización
                    </p>

                    <p class="mt-1 text-sm text-gray-500">
                        FlowHub creará automáticamente una clave única y segura.
                    </p>
                </div>

                <div
                    class="rounded-lg border border-purple-100 bg-white p-4"
                >
                    <p class="text-sm font-semibold text-gray-800">
                        2. Conectá la herramienta
                    </p>

                    <p class="mt-1 text-sm text-gray-500">
                        Usá esa clave para permitir que la herramienta active esta automatización.
                    </p>
                </div>
            </div>

            <p class="mt-4 text-sm text-gray-600">
                La información recibida podrá utilizarse después para aplicar filtros y completar las acciones.
            </p>
        </div>
    </div>
</template>
