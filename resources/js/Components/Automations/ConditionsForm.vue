<script setup>
import { computed, reactive, watch } from 'vue';
import { availableTriggerFields } from '@/lib/triggerFields';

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

/*
 * Las 4 comparaciones más usadas quedan como botones a la vista.
 * El resto (comparaciones numéricas y regex) se esconde detrás
 * de "Más opciones" para no abrumar con una lista de 11 ítems.
 */
const commonOperatorValues = [
    'equals',
    'contains',
    'not_contains',
    'not_equals',
];

const commonOperators = operators.filter((operator) =>
    commonOperatorValues.includes(operator.value)
);

const advancedOperators = operators.filter((operator) =>
    !commonOperatorValues.includes(operator.value)
);

const operatorLabels = Object.fromEntries(
    operators.map((operator) => [operator.value, operator.label])
);

/*
 * Verbo en la frase-resumen para cada comparación (distinto del
 * label del select, que está en infinitivo/sustantivo).
 */
const operatorVerbs = {
    equals: 'sea exactamente',
    not_equals: 'sea distinto de',
    contains: 'contenga',
    not_contains: 'no contenga',
    starts_with: 'empiece con',
    ends_with: 'termine con',
    greater_than: 'sea mayor que',
    greater_than_or_equal: 'sea mayor o igual que',
    less_than: 'sea menor que',
    less_than_or_equal: 'sea menor o igual que',
    matches_regex: 'coincida con el patrón',
};

/*
 * Frase con artículo para cada dato disponible del disparador,
 * usada en el resumen en lenguaje simple de cada filtro.
 */
const fieldArticlePhrases = {
    'issue.title': 'el título del issue',
    'issue.body': 'la descripción del issue',
    'sender.login': 'el usuario que abrió el issue',
    'repository.full_name': 'el repositorio',
};

/*
 * "Más opciones" se abre por filtro. Si el filtro ya tiene
 * seleccionada una comparación avanzada (p. ej. al editar una
 * automatización guardada), se muestra abierto de entrada.
 */
const expandedOperators = reactive({});

const isAdvancedOperator = (operator) =>
    !commonOperatorValues.includes(operator);

const operatorsExpanded = (index, condition) =>
    expandedOperators[index] ?? isAdvancedOperator(condition.operator);

const toggleAdvancedOperators = (index, condition) => {
    expandedOperators[index] = !operatorsExpanded(index, condition);
};

/*
 * Resumen en lenguaje simple de lo que hace el filtro, para que
 * alcance con leer una frase en vez de interpretar campo/operador/valor.
 */
const conditionSummary = (condition) => {
    const phrase = isMcp.value
        ? (condition.field
            ? `el dato "${condition.field}"`
            : 'el dato que elijas')
        : (fieldArticlePhrases[condition.field] ?? 'el dato que elijas');

    const verb =
        operatorVerbs[condition.operator] ?? 'cumpla la condición';

    const value = condition.value
        ? `"${condition.value}"`
        : '…';

    return `Va a continuar cuando ${phrase} ${verb} ${value}.`;
};

const availableFields = computed(() =>
    availableTriggerFields(props.trigger)
);

const isMcp = computed(() => {
    return props.trigger.type === 'mcp';
});

/*
 * MCP (Claude Desktop) no ofrece filtros -solo activa o consulta
 * la automatización por nombre, sin datos propios que filtrar-,
 * así que solo hay filtros cuando el evento elegido trae datos.
 */
const conditionsAvailable = computed(() =>
    availableFields.value.length > 0
);

const addCondition = () => {
    props.conditions.push({
        field: availableFields.value[0]?.value ?? '',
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
         * Los horarios no reciben datos externos, y MCP solo
         * activa o consulta la automatización por nombre -ninguno
         * de los dos manda datos propios para filtrar-.
         */
        if (
            props.trigger.type === 'schedule' ||
            props.trigger.type === 'mcp'
        ) {
            props.conditions.splice(0);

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
        <!-- MCP: SIN FILTROS -->
        <!-- ======================================= -->

        <div v-else-if="trigger.type === 'mcp'">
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
                    Claude Desktop (u otra herramienta MCP conectada) solo
                    activa o consulta la automatización por nombre — no manda
                    datos propios para filtrar, así que FlowHub continúa
                    directo con las acciones apenas se activa.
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
            <!-- WEBHOOK SIN DATOS -->
            <!-- ======================================= -->

            <div
                v-if="!conditionsAvailable"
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
                                    Completá la frase de abajo.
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

                        <!-- FRASE: DATO + COMPARACIÓN + VALOR -->
                        <div class="mt-5">
                            <div
                                class="flex flex-wrap items-center gap-2 text-sm"
                            >
                                <span
                                    class="font-semibold text-gray-700"
                                >
                                    Continuar solo si
                                </span>

                                <!-- DATO: EVENTO -->
                                <select
                                    v-model="condition.field"
                                    class="rounded-full border-purple-200 bg-white py-1.5 pl-3 text-sm font-semibold text-[#581C87] shadow-sm"
                                >
                                    <option
                                        v-for="field in availableFields"
                                        :key="field.value"
                                        :value="field.value"
                                    >
                                        {{ field.label }}
                                    </option>
                                </select>

                                <span
                                    class="font-semibold text-gray-700"
                                >
                                    {{
                                        operatorLabels[
                                            condition.operator
                                        ]?.toLowerCase() ??
                                        'cumple'
                                    }}
                                </span>

                                <input
                                    v-model="condition.value"
                                    type="text"
                                    class="w-36 rounded-full border-gray-300 px-3 py-1.5 text-center text-sm font-semibold shadow-sm"
                                    placeholder="Ej: high"
                                />
                            </div>

                            <!-- COMPARACIONES: BOTONES -->
                            <div
                                class="mt-4 flex flex-wrap items-center gap-2"
                            >
                                <button
                                    v-for="operator in commonOperators"
                                    :key="operator.value"
                                    type="button"
                                    class="rounded-full border px-3 py-1.5 text-xs font-semibold transition"
                                    :class="
                                        condition.operator ===
                                        operator.value
                                            ? 'border-[#581C87] bg-[#581C87] text-white'
                                            : 'border-gray-300 text-gray-600 hover:border-[#581C87] hover:text-[#581C87]'
                                    "
                                    @click="
                                        condition.operator =
                                            operator.value
                                    "
                                >
                                    {{ operator.label }}
                                </button>

                                <button
                                    type="button"
                                    class="rounded-full border border-dashed border-gray-300 px-3 py-1.5 text-xs font-semibold text-gray-400 hover:border-gray-400 hover:text-gray-600"
                                    @click="
                                        toggleAdvancedOperators(
                                            index,
                                            condition
                                        )
                                    "
                                >
                                    {{
                                        operatorsExpanded(
                                            index,
                                            condition
                                        )
                                            ? 'Menos opciones ﹀'
                                            : 'Más opciones ﹀'
                                    }}
                                </button>

                                <div
                                    v-if="
                                        operatorsExpanded(
                                            index,
                                            condition
                                        )
                                    "
                                    class="mt-1 flex w-full flex-wrap gap-2 border-t border-dashed border-gray-200 pt-3"
                                >
                                    <button
                                        v-for="operator in advancedOperators"
                                        :key="operator.value"
                                        type="button"
                                        class="rounded-full border px-3 py-1.5 text-xs font-semibold transition"
                                        :class="
                                            condition.operator ===
                                            operator.value
                                                ? 'border-[#581C87] bg-[#581C87] text-white'
                                                : 'border-gray-300 text-gray-600 hover:border-[#581C87] hover:text-[#581C87]'
                                        "
                                        @click="
                                            condition.operator =
                                                operator.value
                                        "
                                    >
                                        {{ operator.label }}
                                    </button>
                                </div>
                            </div>

                            <p
                                v-if="
                                    errors[
                                        `conditions.${index}.field`
                                    ]
                                "
                                class="mt-2 text-sm text-red-600"
                            >
                                {{
                                    errors[
                                        `conditions.${index}.field`
                                    ]
                                }}
                            </p>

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

                            <!-- RESUMEN EN LENGUAJE SIMPLE -->
                            <div
                                class="mt-4 rounded-lg bg-green-50 px-3 py-2.5"
                            >
                                <p
                                    class="text-sm font-medium text-green-700"
                                >
                                    {{ conditionSummary(condition) }}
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
