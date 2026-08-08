<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ProviderIcon from '@/Components/ProviderIcon.vue';
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    catalog: {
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

const actions = computed(() =>
    props.catalog.flatMap((group) =>
        group.actions.map((action) => ({ ...action, provider: group.provider }))
    )
);
</script>

<template>
    <Head title="Catálogo de acciones" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-2xl font-semibold leading-tight text-[#581C87]">
                Catálogo de acciones
            </h2>
        </template>

        <div class="py-4">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="mb-6">
                            <h3 class="text-lg font-semibold text-[#0B1440]">
                                Acciones disponibles
                            </h3>

                            <p class="mt-1 text-sm text-gray-600">
                                Estas son las acciones que podés encadenar al configurar una automatización, agrupadas por proveedor.
                            </p>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            <div
                                v-for="action in actions"
                                :key="`${action.provider}-${action.type}`"
                                class="rounded-lg border border-purple-400 bg-white p-5 transition-transform duration-300 hover:scale-105 hover:shadow-md"
                            >
                                <div class="mb-2 flex items-center gap-2">
                                    <ProviderIcon :provider="action.provider" size="xs" />
                                    <span class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                                        {{ providerLabels[action.provider] ?? action.provider }}
                                    </span>
                                </div>

                                <p class="font-semibold text-[#581C87]">
                                    {{ action.label }}
                                </p>
                                <p class="mt-1 text-sm text-gray-600">
                                    {{ action.description }}
                                </p>

                                <div class="mt-3 flex flex-wrap gap-1.5">
                                    <span
                                        v-for="field in action.fields"
                                        :key="field.name"
                                        class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600"
                                    >
                                        {{ field.label }}<span v-if="field.required" class="ml-0.5 text-fuchsia-600">*</span>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
