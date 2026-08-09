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

const availableFields = computed(() => {
    if (
        props.trigger.type === 'webhook' &&
        props.trigger.provider === 'github'
    ) {
        return githubFields;
    }

    return [];
});

const conditionsAvailable = computed(() => {
    return availableFields.value.length > 0;
});

const addCondition = () => {
    props.conditions.push({
        field: availableFields.value[0]?.value ?? '',
        operator: 'contains',
        value: '',
    });
};

const removeCondition = (index) => {
    props.conditions.splice(index, 1);
};

/*
 * Si el usuario cambia a un disparador programado,
 * las condiciones basadas en datos de GitHub dejan de tener sentido.
 */
watch(
    () => [props.trigger.type, props.trigger.provider],
    () => {
        if (!conditionsAvailable.value) {
            props.conditions.splice(0);
            return;
        }

        /*
         * Si cambia el proveedor, evitamos conservar campos
         * que ya no pertenecen al disparador seleccionado.
         */
        props.conditions.forEach((condition) => {
            const validField = availableFields.value.some(
                (field) => field.value === condition.field
            );

            if (!validField) {
                condition.field =
                    availableFields.value[0]?.value ?? '';
            }
        });
    }
);
</script>

<template>
    <div class="mt-8 border-t pt-6">
        <!-- PROGRAMADO -->
        <div v-if="trigger.type === 'schedule'">
            <h3 class="text-lg font-semibold text-gray-900">
                Condiciones
            </h3>

            <div class="mt-3 rounded-lg bg-gray-50 p-4">
                <p class="text-sm text-gray-600">
                    Las automatizaciones programadas se ejecutarán
                    directamente en el horario seleccionado.
                </p>
            </div>
        </div>

        <!-- EVENTO -->
        <div v-else>
            <div class="flex items-center justify-between gap-4">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900">
                        Solo si...
                        <span class="text-sm font-normal text-gray-500">
                            (opcional)
                        </span>
                    </h3>

                    <p class="mt-1 text-sm text-gray-500">
                        Agregá condiciones si querés que la automatización
                        continúe únicamente cuando se cumplan ciertos datos
                        del evento.
                    </p>
                </div>

                <button
                    v-if="conditionsAvailable"
                    type="button"
                    class="rounded-md border border-indigo-300 px-4 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-50"
                    @click="addCondition"
                >
                    + Agregar condición
                </button>
            </div>

            <!-- No hay campos disponibles -->
            <div
                v-if="!conditionsAvailable"
                class="mt-4 rounded-lg bg-gray-50 p-4"
            >
                <p class="text-sm text-gray-600">
                    Seleccioná primero un servicio y un evento para
                    configurar condiciones.
                </p>
            </div>

            <!-- LISTA DE CONDICIONES -->
            <div
                v-for="(condition, index) in conditions"
                :key="index"
                class="mt-4 rounded-lg border border-gray-200 p-4"
            >
                <div class="flex items-center justify-between">
                    <span class="text-sm font-semibold text-gray-700">
                        Condición {{ index + 1 }}
                    </span>

                    <button
                        type="button"
                        class="text-sm font-medium text-red-600 hover:text-red-700"
                        @click="removeCondition(index)"
                    >
                        Quitar
                    </button>
                </div>

                <div class="mt-3 grid gap-4 md:grid-cols-3">

                    <!-- DATO -->
                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700"
                        >
                            Dato
                        </label>

                        <select
                            v-model="condition.field"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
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
                            v-if="errors[`conditions.${index}.field`]"
                            class="mt-1 text-sm text-red-600"
                        >
                            {{ errors[`conditions.${index}.field`] }}
                        </p>
                    </div>

                    <!-- CONDICIÓN -->
                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700"
                        >
                            Condición
                        </label>

                        <select
                            v-model="condition.operator"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                        >
                            <option value="equals">
                                Es igual a
                            </option>

                            <option value="not_equals">
                                No es igual a
                            </option>

                            <option value="contains">
                                Contiene
                            </option>
                        </select>

                        <p
                            v-if="errors[`conditions.${index}.operator`]"
                            class="mt-1 text-sm text-red-600"
                        >
                            {{ errors[`conditions.${index}.operator`] }}
                        </p>
                    </div>

                    <!-- VALOR -->
                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700"
                        >
                            Valor
                        </label>

                        <input
                            v-model="condition.value"
                            type="text"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                            placeholder="Ej: error"
                        />

                        <p
                            v-if="errors[`conditions.${index}.value`]"
                            class="mt-1 text-sm text-red-600"
                        >
                            {{ errors[`conditions.${index}.value`] }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- SIN CONDICIONES -->
            <div
                v-if="
                    conditionsAvailable &&
                    conditions.length === 0
                "
                class="mt-4 rounded-lg bg-gray-50 p-4"
            >
                <p class="text-sm text-gray-600">
                    No agregaste condiciones. La automatización continuará
                    cada vez que ocurra el evento seleccionado.
                </p>
            </div>
        </div>
    </div>
</template>
