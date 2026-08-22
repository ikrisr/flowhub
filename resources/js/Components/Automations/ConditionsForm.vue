<script setup>
import { computed, watch } from 'vue';

const props = defineProps({
    conditions: {
        type: Array,
        required: true,
    },

    trigger: {
        type: Object,
        required: true,
    },

    errors: {
        type: Object,
        default: () => ({}),
    },
});

/*
 * Datos conocidos cuando el inicio proviene de GitHub.
 */
const githubFields = [
    {
        value: 'issue.title',
        label: 'Título del issue',
    },
    {
        value: 'issue.body',
        label: 'Descripción del issue',
    },
    {
        value: 'sender.login',
        label: 'Usuario que abrió el issue',
    },
    {
        value: 'repository.full_name',
        label: 'Repositorio',
    },
];

/*
 * Comparaciones disponibles.
 * Los nombres técnicos se mantienen internamente,
 * pero el usuario ve textos más sencillos.
 */
const operators = [
    {
        value: 'equals',
        label: 'Es igual a',
    },
    {
        value: 'not_equals',
        label: 'Es diferente de',
    },
    {
        value: 'contains',
        label: 'Contiene',
    },
    {
        value: 'not_contains',
        label: 'No contiene',
    },
    {
        value: 'starts_with',
        label: 'Empieza con',
    },
    {
        value: 'ends_with',
        label: 'Termina con',
    },
    {
        value: 'greater_than',
        label: 'Es mayor que',
    },
    {
        value: 'greater_than_or_equal',
        label: 'Es mayor o igual que',
    },
    {
        value: 'less_than',
        label: 'Es menor que',
    },
    {
        value: 'less_than_or_equal',
        label: 'Es menor o igual que',
    },
    {
        value: 'matches_regex',
        label: 'Coincide con un patrón',
    },
];

const availableFields = computed(() => {
    if (
        props.trigger.type === 'webhook' &&
        props.trigger.provider === 'github'
    ) {
        return githubFields;
    }

    return [];
});

const isMcp = computed(() => {
    return props.trigger.type === 'mcp';
});

const conditionsAvailable = computed(() => {
    if (isMcp.value) {
        return true;
    }

    return availableFields.value.length > 0;
});

const addCondition = () => {
    props.conditions.push({
        field: isMcp.value
            ? ''
            : (availableFields.value[0]?.value ?? ''),

        operator: 'equals',

        value: '',

        logic: 'and',
    });
};

const removeCondition = (index) => {
    props.conditions.splice(index, 1);
};

/*
 * Mantiene los filtros compatibles con la forma
 * de inicio seleccionada.
 */
watch(
    () => [
        props.trigger.type,
        props.trigger.provider,
    ],
    () => {
        /*
         * Los horarios no reciben datos externos,
         * por lo que no necesitan filtros.
         */
        if (props.trigger.type === 'schedule') {
            props.conditions.splice(0);

            return;
        }

        /*
         * Una app externa puede enviar distintos
         * tipos de información, así que permitimos
         * que el usuario indique el dato manualmente.
         */
        if (props.trigger.type === 'mcp') {
            return;
        }

        /*
         * Si el evento elegido no ofrece datos
         * configurables, eliminamos filtros previos.
         */
        if (!conditionsAvailable.value) {
            props.conditions.splice(0);

            return;
        }

        /*
         * Cuando cambia la aplicación, evitamos
         * conservar un dato que ya no corresponda.
         */
        props.conditions.forEach((condition) => {
            const validField =
                availableFields.value.some(
                    (field) =>
                        field.value ===
                        condition.field
                );

            if (!validField) {
                condition.field =
                    availableFields.value[0]?.value
                    ?? '';
            }
        });
    }
);
</script>

<template>
    <div class="mt-8 border-t border-gray-200 pt-7">

        <!-- ======================================= -->
        <!-- HORARIO: SIN FILTROS -->
        <!-- ======================================= -->

        <div v-if="trigger.type === 'schedule'">
            <div class="flex items-start gap-3">
                <div
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gray-100 font-semibold text-gray-600"
                >
                    2
                </div>

                <div>
                    <h3 class="text-lg font-semibold text-gray-900">
                        ¿Querés agregar filtros?
                    </h3>

                    <p class="mt-1 text-sm text-gray-500">
                        No hace falta en este caso.
                    </p>
                </div>
            </div>

            <div
                class="mt-4 rounded-xl border border-gray-200 bg-gray-50 p-5"
            >
                <p class="font-medium text-gray-800">
                    Esta automatización se ejecutará directamente
                </p>

                <p class="mt-1 text-sm text-gray-600">
                    Como elegiste un horario, FlowHub la iniciará
                    automáticamente cuando llegue el momento configurado.
                </p>
            </div>
        </div>

        <!-- ======================================= -->
        <!-- EVENTO / APP EXTERNA -->
        <!-- ======================================= -->

        <div v-else>
            <div
                class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between"
            >
                <div class="flex items-start gap-3">
                    <div
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-purple-100 font-semibold text-[#581C87]"
                    >
                        2
                    </div>

                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h3
                                class="text-lg font-semibold text-gray-900"
                            >
                                Filtrar cuándo continuar
                            </h3>

                            <span
                                class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-500"
                            >
                                Opcional
                            </span>
                        </div>

                        <p class="mt-1 text-sm text-gray-500">
                            Usá filtros solamente si querés que FlowHub
                            continúe en situaciones específicas.
                        </p>
                    </div>
                </div>

                <button
                    v-if="conditionsAvailable"
                    type="button"
                    class="shrink-0 rounded-lg border border-purple-300 bg-white px-4 py-2 text-sm font-semibold text-[#581C87] transition hover:bg-purple-50"
                    @click="addCondition"
                >
                    + Agregar filtro
                </button>
            </div>

            <!-- ======================================= -->
            <!-- MCP SIN FILTROS -->
            <!-- ======================================= -->

            <div
                v-if="
                    isMcp &&
                    conditions.length === 0
                "
                class="mt-5 rounded-xl border border-gray-200 bg-gray-50 p-5"
            >
                <div class="flex items-start gap-3">
                    <div
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-green-100 text-sm font-semibold text-green-700"
                    >
                        ✓
                    </div>

                    <div>
                        <p class="font-medium text-gray-800">
                            Por ahora, cualquier activación podrá continuar
                        </p>

                        <p class="mt-1 text-sm text-gray-600">
                            No agregaste filtros. Cuando una herramienta
                            conectada active FlowHub, la automatización
                            continuará directamente con las acciones.
                        </p>
                    </div>
                </div>

                <div
                    class="mt-4 rounded-lg border border-purple-100 bg-white p-4"
                >
                    <p class="text-sm font-medium text-gray-700">
                        ¿Cuándo puede servir un filtro?
                    </p>

                    <p class="mt-1 text-sm text-gray-500">
                        Por ejemplo, podés continuar solamente cuando
                        la prioridad sea alta, el mensaje contenga una
                        palabra específica o corresponda a cierto usuario.
                    </p>
                </div>
            </div>

            <!-- ======================================= -->
            <!-- WEBHOOK SIN DATOS -->
            <!-- ======================================= -->

            <div
                v-if="
                    !isMcp &&
                    !conditionsAvailable
                "
                class="mt-5 rounded-xl border border-gray-200 bg-gray-50 p-5"
            >
                <p class="font-medium text-gray-800">
                    Primero elegí qué evento querés usar
                </p>

                <p class="mt-1 text-sm text-gray-600">
                    Cuando seleccionés una aplicación y un evento,
                    FlowHub te mostrará los datos disponibles para filtrar.
                </p>
            </div>

            <!-- ======================================= -->
            <!-- FILTROS -->
            <!-- ======================================= -->

            <div
                v-if="conditions.length > 0"
                class="mt-5 space-y-4"
            >
                <div
                    v-for="(condition, index) in conditions"
                    :key="index"
                >
                    <!-- RELACIÓN ENTRE FILTROS -->
                    <div
                        v-if="index > 0"
                        class="my-3 flex items-center gap-3"
                    >
                        <div class="h-px flex-1 bg-gray-200"></div>

                        <span
                            class="rounded-full bg-purple-50 px-3 py-1 text-xs font-semibold text-[#581C87]"
                        >
                            {{
                                conditions[index - 1].logic === 'or'
                                    ? 'O también'
                                    : 'Y además'
                            }}
                        </span>

                        <div class="h-px flex-1 bg-gray-200"></div>
                    </div>

                    <div
                        class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm"
                    >
                        <!-- CABECERA -->
                        <div
                            class="flex items-center justify-between gap-4"
                        >
                            <div>
                                <p
                                    class="font-semibold text-gray-900"
                                >
                                    Filtro {{ index + 1 }}
                                </p>

                                <p
                                    class="mt-0.5 text-xs text-gray-500"
                                >
                                    Definí qué información debe cumplir
                                    esta regla.
                                </p>
                            </div>

                            <button
                                type="button"
                                class="text-sm font-medium text-red-600 hover:text-red-700"
                                @click="removeCondition(index)"
                            >
                                Quitar
                            </button>
                        </div>

                        <!-- CAMPOS -->
                        <div
                            class="mt-5 grid gap-4 md:grid-cols-3"
                        >
                            <!-- DATO -->
                            <div>
                                <label
                                    class="block text-sm font-medium text-gray-700"
                                >
                                    Qué dato revisar
                                </label>

                                <!-- MCP -->
                                <input
                                    v-if="isMcp"
                                    v-model="condition.field"
                                    type="text"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                                    placeholder="Ej: priority"
                                />

                                <!-- EVENTO -->
                                <select
                                    v-else
                                    v-model="condition.field"
                                    class="mt-1 block w-full rounded-md border-gray-300 bg-white shadow-sm"
                                >
                                    <option
                                        v-for="field in availableFields"
                                        :key="field.value"
                                        :value="field.value"
                                    >
                                        {{ field.label }}
                                    </option>
                                </select>

                                <p
                                    v-if="isMcp"
                                    class="mt-1 text-xs text-gray-500"
                                >
                                    Ejemplos: priority, message
                                    o user.email
                                </p>

                                <p
                                    v-if="
                                        errors[
                                            `conditions.${index}.field`
                                        ]
                                    "
                                    class="mt-1 text-sm text-red-600"
                                >
                                    {{
                                        errors[
                                            `conditions.${index}.field`
                                        ]
                                    }}
                                </p>
                            </div>

                            <!-- COMPARACIÓN -->
                            <div>
                                <label
                                    class="block text-sm font-medium text-gray-700"
                                >
                                    Qué debe cumplir
                                </label>

                                <select
                                    v-model="condition.operator"
                                    class="mt-1 block w-full rounded-md border-gray-300 bg-white shadow-sm"
                                >
                                    <option
                                        v-for="operator in operators"
                                        :key="operator.value"
                                        :value="operator.value"
                                    >
                                        {{ operator.label }}
                                    </option>
                                </select>

                                <p
                                    v-if="
                                        errors[
                                            `conditions.${index}.operator`
                                        ]
                                    "
                                    class="mt-1 text-sm text-red-600"
                                >
                                    {{
                                        errors[
                                            `conditions.${index}.operator`
                                        ]
                                    }}
                                </p>
                            </div>

                            <!-- VALOR -->
                            <div>
                                <label
                                    class="block text-sm font-medium text-gray-700"
                                >
                                    Valor esperado
                                </label>

                                <input
                                    v-model="condition.value"
                                    type="text"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                                    placeholder="Ej: high"
                                />

                                <p
                                    v-if="
                                        errors[
                                            `conditions.${index}.value`
                                        ]
                                    "
                                    class="mt-1 text-sm text-red-600"
                                >
                                    {{
                                        errors[
                                            `conditions.${index}.value`
                                        ]
                                    }}
                                </p>
                            </div>
                        </div>

                        <!-- AND / OR -->
                        <div
                            v-if="
                                index <
                                conditions.length - 1
                            "
                            class="mt-5 border-t border-gray-100 pt-4"
                        >
                            <p
                                class="text-sm font-medium text-gray-700"
                            >
                                ¿Cómo se combina con el siguiente filtro?
                            </p>

                            <div
                                class="mt-2 grid max-w-lg gap-2 sm:grid-cols-2"
                            >
                                <button
                                    type="button"
                                    class="rounded-lg border p-3 text-left transition"
                                    :class="
                                        condition.logic === 'and'
                                            ? 'border-purple-400 bg-purple-50'
                                            : 'border-gray-200 hover:bg-gray-50'
                                    "
                                    @click="
                                        condition.logic = 'and'
                                    "
                                >
                                    <p
                                        class="text-sm font-semibold text-gray-800"
                                    >
                                        Deben cumplirse ambos
                                    </p>

                                    <p
                                        class="mt-0.5 text-xs text-gray-500"
                                    >
                                        Este filtro Y el siguiente.
                                    </p>
                                </button>

                                <button
                                    type="button"
                                    class="rounded-lg border p-3 text-left transition"
                                    :class="
                                        condition.logic === 'or'
                                            ? 'border-purple-400 bg-purple-50'
                                            : 'border-gray-200 hover:bg-gray-50'
                                    "
                                    @click="
                                        condition.logic = 'or'
                                    "
                                >
                                    <p
                                        class="text-sm font-semibold text-gray-800"
                                    >
                                        Puede cumplirse cualquiera
                                    </p>

                                    <p
                                        class="mt-0.5 text-xs text-gray-500"
                                    >
                                        Este filtro O el siguiente.
                                    </p>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ======================================= -->
            <!-- WEBHOOK SIN FILTROS -->
            <!-- ======================================= -->

            <div
                v-if="
                    !isMcp &&
                    conditionsAvailable &&
                    conditions.length === 0
                "
                class="mt-5 rounded-xl border border-gray-200 bg-gray-50 p-5"
            >
                <div class="flex items-start gap-3">
                    <div
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-green-100 text-sm font-semibold text-green-700"
                    >
                        ✓
                    </div>

                    <div>
                        <p class="font-medium text-gray-800">
                            Sin filtros
                        </p>

                        <p class="mt-1 text-sm text-gray-600">
                            FlowHub continuará cada vez que ocurra
                            el evento que seleccionaste.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
