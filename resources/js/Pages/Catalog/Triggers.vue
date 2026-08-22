<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ProviderIcon from '@/Components/ProviderIcon.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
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

const icons = {
    schedule: 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0Z',
    webhook: 'M13.828 10.172a4 4 0 010 5.656l-3 3a4 4 0 01-5.656-5.656l1.5-1.5M10.172 13.828a4 4 0 010-5.656l3-3a4 4 0 015.656 5.656l-1.5 1.5',
    mcp: 'M6.75 7.5l3 2.25-3 2.25m4.5 0h3M3.75 3h16.5c.621 0 1.125.504 1.125 1.125v15.75c0 .621-.504 1.125-1.125 1.125H3.75A1.125 1.125 0 012.625 19.875V4.125C2.625 3.504 3.129 3 3.75 3z',
};
</script>

<template>
    <Head title="Catálogo de disparadores" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-[#0B1440]">
                Catálogo de disparadores
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="mb-6">
                            <h3 class="text-lg font-semibold text-[#0B1440]">
                                Disparadores disponibles
                            </h3>

                            <p class="mt-1 text-sm text-gray-600">
                                Cada automatización arranca con uno de estos tipos de disparador.
                            </p>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            <div
                                v-for="trigger in catalog"
                                :key="trigger.type"
                                class="rounded-lg border border-purple-400 bg-white p-5 transition-transform duration-300 hover:scale-105 hover:shadow-md"
                            >
                                <div class="mb-2 flex h-10 w-10 items-center justify-center rounded-full bg-gradient-to-br from-indigo-700 to-fuchsia-600">
                                    <svg class="h-5 w-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" :d="icons[trigger.type]" />
                                    </svg>
                                </div>

                                <p class="font-semibold text-[#581C87]">
                                    {{ trigger.label }}
                                </p>
                                <p class="mt-1 text-sm text-gray-600">
                                    {{ trigger.description }}
                                </p>

                                <div v-if="trigger.providers" class="mt-3 flex flex-wrap gap-1.5">
                                    <span
                                        v-for="provider in trigger.providers"
                                        :key="provider"
                                        class="inline-flex items-center gap-1 rounded-full bg-gray-100 px-2 py-1 text-xs font-medium text-gray-600"
                                    >
                                        <ProviderIcon :provider="provider" size="xs" />
                                        {{ providerLabels[provider] ?? provider }}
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
