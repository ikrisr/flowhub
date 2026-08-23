<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import TriggerForm from '@/Components/Automations/TriggerForm.vue';
import ConditionsForm from '@/Components/Automations/ConditionsForm.vue';
import ActionsForm from '@/Components/Automations/ActionsForm.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { scrollToFirstError } from '@/lib/formErrorScroll';

const props = defineProps({
    automation: {
        type: Object,
        required: true,
    },

    actionCatalog: {
        type: Array,
        required: true,
    },

    triggerCatalog: {
        type: Array,
        required: true,
    },
});

const form = useForm({
    name: props.automation.name ?? '',
    description: props.automation.description ?? '',
    is_active: Boolean(props.automation.is_active),

    trigger: {
        type: props.automation.trigger?.type ?? 'schedule',
        provider: props.automation.trigger?.provider ?? '',

        config: {
            event:
                props.automation.trigger?.config?.event ?? '',

            frequency:
                props.automation.trigger?.config?.frequency ?? 'daily',

            time:
                props.automation.trigger?.config?.time ?? '08:00',

            cron_expression:
                props.automation.trigger?.config?.cron_expression ?? '',
        },
    },

    conditions: (props.automation.conditions ?? []).map(
        (condition) => ({
            field: condition.field,
            operator: condition.operator,
            value: condition.value,
            logic: condition.logic ?? 'and',
        })
    ),

    actions: (props.automation.actions ?? []).length
        ? props.automation.actions.map((action) => ({
              provider: action.provider,
              type: action.type,
              config: action.config ?? {},
          }))
        : [
              {
                  provider: '',
                  type: '',
                  config: {},
              },
          ],
});

const submit = () => {
    form.patch(`/automations/${props.automation.id}`, {
        preserveScroll: true,

        onError: (errors) => {
            scrollToFirstError(errors);
        },
    });
};
</script>

<template>
    <Head :title="`Editar ${automation.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <div>
                <h2
                    class="text-xl font-semibold leading-tight text-[#581C87]"
                >
                    Editar automatización
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Actualizá tu flujo automático paso a paso.
                </p>
            </div>
        </template>

        <div class="py-10">
            <div
                class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8"
            >
                <!-- INTRODUCCIÓN -->
                <div
                    class="mb-6 rounded-2xl border border-purple-100 bg-purple-50 p-6"
                >
                    <div
                        class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between"
                    >
                        <div>
                            <p
                                class="text-sm font-semibold uppercase tracking-wide text-[#581C87]"
                            >
                                Editar automatización
                            </p>

                            <h1
                                class="mt-1 text-2xl font-bold text-gray-900"
                            >
                                {{ automation.name }}
                            </h1>

                            <p
                                class="mt-2 max-w-2xl text-sm text-gray-600"
                            >
                                Revisá cómo se inicia, qué filtros usa y qué
                                acciones debe realizar.
                            </p>
                        </div>

                        <div
                            class="rounded-xl border border-purple-100 bg-white px-4 py-3"
                        >
                            <p
                                class="text-xs font-semibold uppercase tracking-wide text-gray-400"
                            >
                                Estado actual
                            </p>

                            <p
                                class="mt-1 text-sm font-semibold"
                                :class="
                                    form.is_active
                                        ? 'text-green-700'
                                        : 'text-gray-600'
                                "
                            >
                                {{
                                    form.is_active
                                        ? 'Automatización activa'
                                        : 'Automatización pausada'
                                }}
                            </p>
                        </div>
                    </div>
                </div>

                <form @submit.prevent="submit">
                    <!-- ======================================= -->
                    <!-- PASO 1 -->
                    <!-- ======================================= -->

                    <div
                        id="section-basic"
                        class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm"
                    >
                        <div class="p-6">
                            <div
                                class="flex items-start gap-3"
                            >
                                <div
                                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-purple-100 font-semibold text-[#581C87]"
                                >
                                    1
                                </div>

                                <div>
                                    <h3
                                        class="text-lg font-semibold text-gray-900"
                                    >
                                        Información de la automatización
                                    </h3>

                                    <p
                                        class="mt-1 text-sm text-gray-500"
                                    >
                                        Podés cambiar el nombre, la descripción
                                        o dejarla pausada temporalmente.
                                    </p>
                                </div>
                            </div>

                            <div class="mt-6 grid gap-5">
                                <!-- NOMBRE -->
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
                                        class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500"
                                        placeholder="Ej: Avisar cuando llegue un issue urgente"
                                    />

                                    <p
                                        class="mt-1 text-xs text-gray-500"
                                    >
                                        Elegí un nombre fácil de reconocer.
                                    </p>

                                    <p
                                        v-if="form.errors.name"
                                        class="mt-1 text-sm text-red-600"
                                    >
                                        {{ form.errors.name }}
                                    </p>
                                </div>

                                <!-- DESCRIPCIÓN -->
                                <div>
                                    <label
                                        for="description"
                                        class="block text-sm font-medium text-gray-700"
                                    >
                                        Descripción
                                        <span
                                            class="font-normal text-gray-400"
                                        >
                                            (opcional)
                                        </span>
                                    </label>

                                    <textarea
                                        id="description"
                                        v-model="form.description"
                                        rows="3"
                                        class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500"
                                        placeholder="Contá brevemente para qué sirve esta automatización."
                                    ></textarea>

                                    <p
                                        v-if="form.errors.description"
                                        class="mt-1 text-sm text-red-600"
                                    >
                                        {{ form.errors.description }}
                                    </p>
                                </div>

                                <!-- ESTADO -->
                                <div
                                    class="rounded-xl border border-gray-200 bg-gray-50 p-4"
                                >
                                    <label
                                        class="flex cursor-pointer items-start gap-3"
                                    >
                                        <input
                                            v-model="form.is_active"
                                            type="checkbox"
                                            class="mt-1 rounded border-gray-300 text-[#581C87] focus:ring-purple-500"
                                        />

                                        <div>
                                            <p
                                                class="font-medium text-gray-800"
                                            >
                                                Mantener activa
                                            </p>

                                            <p
                                                class="mt-1 text-sm text-gray-500"
                                            >
                                                Si la desmarcás, FlowHub
                                                conservará la configuración
                                                pero no ejecutará la
                                                automatización.
                                            </p>
                                        </div>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ======================================= -->
                    <!-- PASOS 2, 3 Y 4 -->
                    <!-- ======================================= -->

                    <div
                        class="mt-6 overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm"
                    >
                        <div class="p-6">
                            <div id="section-trigger">
                                <TriggerForm
                                    :trigger="form.trigger"
                                    :trigger-catalog="triggerCatalog"
                                    :errors="form.errors"
                                />
                            </div>

                            <div id="section-conditions">
                                <ConditionsForm
                                    :conditions="form.conditions"
                                    :trigger="form.trigger"
                                    :errors="form.errors"
                                />
                            </div>

                            <div id="section-actions">
                                <ActionsForm
                                    :actions="form.actions"
                                    :action-catalog="actionCatalog"
                                    :trigger="form.trigger"
                                    :errors="form.errors"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- ======================================= -->
                    <!-- RESUMEN FINAL -->
                    <!-- ======================================= -->

                    <div
                        class="mt-6 rounded-2xl border border-purple-100 bg-purple-50 p-5"
                    >
                        <div
                            class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between"
                        >
                            <div>
                                <h3
                                    class="font-semibold text-gray-900"
                                >
                                    Revisá los cambios
                                </h3>

                                <p
                                    class="mt-1 text-sm text-gray-600"
                                >
                                    Guardá cuando estés conforme con la nueva
                                    configuración.
                                </p>
                            </div>

                            <div
                                class="flex flex-wrap gap-2 text-xs font-medium"
                            >
                                <span
                                    class="rounded-full bg-white px-3 py-1 text-gray-600"
                                >
                                    {{
                                        form.conditions.length
                                    }}
                                    {{
                                        form.conditions.length === 1
                                            ? 'filtro'
                                            : 'filtros'
                                    }}
                                </span>

                                <span
                                    class="rounded-full bg-white px-3 py-1 text-gray-600"
                                >
                                    {{ form.actions.length }}
                                    {{
                                        form.actions.length === 1
                                            ? 'acción'
                                            : 'acciones'
                                    }}
                                </span>

                                <span
                                    class="rounded-full bg-white px-3 py-1"
                                    :class="
                                        form.is_active
                                            ? 'text-green-700'
                                            : 'text-gray-500'
                                    "
                                >
                                    {{
                                        form.is_active
                                            ? 'Activa'
                                            : 'Pausada'
                                    }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- BOTONES -->
                    <div
                        class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end"
                    >
                        <Link
                            :href="`/automations/${automation.id}`"
                            class="rounded-lg border border-gray-300 px-5 py-2.5 text-center text-sm font-semibold text-gray-700 transition hover:bg-gray-50"
                        >
                            Cancelar
                        </Link>

                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="rounded-lg bg-[#581C87] px-6 py-2.5 text-sm font-semibold text-white transition hover:bg-purple-800 disabled:cursor-not-allowed disabled:opacity-50"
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
    </AuthenticatedLayout>
</template>
