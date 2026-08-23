<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import ProviderIcon from '@/Components/ProviderIcon.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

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

const providersOf = (action) => action.providers ?? [action.provider];

const selectedAction = ref(null);

const openAction = (action) => {
    selectedAction.value = action;
};

const closeModal = () => {
    selectedAction.value = null;
};

const recipes = [
    {
        id: 'github-issue-to-slack',
        title: 'Avisar en Slack cuando se abre un issue',
        description: 'Cada vez que se crea un issue nuevo en el repositorio que elijas, FlowHub te manda un mensaje a Slack con el título.',
        trigger: { provider: 'github', label: 'Se abre un issue' },
        actions: [
            { provider: 'slack', label: 'Enviar mensaje' },
        ],
        previewProvider: 'slack',
        previewMessage: 'Nuevo issue en flowhub/flowhub: Arreglar el botón de guardar',
    },
    {
        id: 'github-issue-assign-and-notify',
        title: 'Asignar un issue a tu colaborador y avisarle',
        description: 'Cuando se abre un issue nuevo en GitHub, FlowHub se lo asigna automáticamente a la persona que elijas y le manda un correo avisándole.',
        trigger: { provider: 'github', label: 'Se abre un issue' },
        actions: [
            { provider: 'github', label: 'Asignar issue' },
            { provider: 'gmail', label: 'Enviar correo' },
        ],
    },
    {
        id: 'github-issue-to-discord',
        title: 'Avisa a tu grupo de Discord cuando se abre un issue nuevo',
        description: 'Cada vez que se crea un issue nuevo en el repositorio que elijas, FlowHub le manda un mensaje al canal de Discord de tu equipo con el título.',
        trigger: { provider: 'github', label: 'Se abre un issue' },
        actions: [
            { provider: 'discord', label: 'Enviar mensaje' },
        ],
        previewProvider: 'discord',
        previewMessage: 'Nuevo issue en flowhub/flowhub: Arreglar el botón de guardar',
    },
];

const selectedRecipe = ref(null);

const openRecipe = (recipe) => {
    selectedRecipe.value = recipe;
};

const closeRecipeModal = () => {
    selectedRecipe.value = null;
};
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
                <div class="mb-6 overflow-hidden bg-white shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="mb-6">
                            <h3 class="text-lg font-semibold text-[#0B1440]">
                                Combinaciones populares
                            </h3>

                            <p class="mt-1 text-sm text-gray-600">
                                Automatizaciones que ya suelen armarse combinando un disparador y una acción de proveedores distintos.
                            </p>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            <button
                                v-for="recipe in recipes"
                                :key="recipe.id"
                                type="button"
                                class="rounded-lg border border-purple-400 bg-gradient-to-br from-purple-50 to-white p-5 text-left transition-transform duration-300 hover:scale-105 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-fuchsia-500"
                                @click="openRecipe(recipe)"
                            >
                                <div class="flex flex-wrap items-center gap-2">
                                    <ProviderIcon :provider="recipe.trigger.provider" size="sm" />

                                    <template v-for="action in recipe.actions" :key="action.provider + action.label">
                                        <svg class="h-4 w-4 shrink-0 text-purple-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                                        </svg>
                                        <ProviderIcon :provider="action.provider" size="sm" />
                                    </template>
                                </div>

                                <p class="mt-3 font-semibold text-[#581C87]">
                                    {{ recipe.title }}
                                </p>
                                <p class="mt-1 text-sm text-gray-600">
                                    {{ recipe.description }}
                                </p>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="mb-6 overflow-hidden bg-white shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="mb-4 text-lg font-semibold text-[#0B1440]">
                            Aplicaciones externas
                        </h3>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div
                                class="rounded-lg border border-purple-400 bg-white p-5 transition-transform duration-300 hover:scale-105 hover:shadow-md"
                            >
                                <div class="flex items-center gap-2 text-sm font-medium text-gray-600">
                                    <span
                                        class="flex h-5 w-5 items-center justify-center rounded-full bg-orange-500 text-xs text-white"
                                    >
                                        ✦
                                    </span>

                                    CLAUDE DESKTOP
                                </div>

                                <p class="mt-3 font-semibold text-[#581C87]">
                                    Iniciar automatizaciones
                                </p>

                                <p class="mt-1 text-sm text-gray-600">
                                    Permite iniciar automatizaciones de FlowHub desde Claude Desktop.
                                </p>

                                <div class="mt-3 flex flex-wrap gap-2">
                                    <span
                                        class="rounded-full bg-gray-100 px-3 py-1 text-xs text-gray-600"
                                    >
                                        Consultar automatizaciones
                                    </span>

                                    <span
                                        class="rounded-full bg-gray-100 px-3 py-1 text-xs text-gray-600"
                                    >
                                        Iniciar por nombre
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="mb-6">
                            <h3 class="text-lg font-semibold text-[#0B1440]">
                                Acciones disponibles
                            </h3>

                            <p class="mt-1 text-sm text-gray-600">
                                Estas son las acciones que podés encadenar al configurar una automatización, agrupadas por proveedor. Tocá una para ver más detalle.
                            </p>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            <button
                                v-for="action in actions"
                                :key="`${action.provider}-${action.type}`"
                                type="button"
                                class="rounded-lg border border-purple-400 bg-white p-5 text-left transition-transform duration-300 hover:scale-105 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-fuchsia-500"
                                @click="openAction(action)"
                            >
                                <div class="mb-2 flex items-center gap-2">
                                    <div class="flex -space-x-1">
                                        <ProviderIcon
                                            v-for="provider in providersOf(action)"
                                            :key="provider"
                                            :provider="provider"
                                            size="xs"
                                            class="ring-2 ring-white"
                                        />
                                    </div>
                                    <span class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                                        {{ providersOf(action).map((p) => providerLabels[p] ?? p).join(' + ') }}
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
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <Modal :show="!!selectedAction" max-width="md" @close="closeModal">
            <div v-if="selectedAction" class="relative p-6">
                <button
                    type="button"
                    class="absolute right-4 top-4 rounded-full p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-600"
                    @click="closeModal"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>

                <div class="flex -space-x-2">
                    <ProviderIcon
                        v-for="provider in providersOf(selectedAction)"
                        :key="provider"
                        :provider="provider"
                        size="lg"
                        class="ring-2 ring-white"
                    />
                </div>

                <h2 class="mt-3 text-xl font-bold text-[#0B1440]">
                    {{ selectedAction.label }}
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    {{ providersOf(selectedAction).map((p) => providerLabels[p] ?? p).join(' + ') }} · {{ selectedAction.description }}
                </p>

                <div v-if="selectedAction.fields?.length" class="mt-4 flex flex-wrap gap-1.5">
                    <span
                        v-for="field in selectedAction.fields"
                        :key="field.name"
                        class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600"
                    >
                        {{ field.label }}<span v-if="field.required" class="ml-0.5 text-fuchsia-600">*</span>
                    </span>
                </div>

                <div class="mt-5 flex items-center justify-between gap-1 rounded-lg bg-purple-50 px-3 py-4">
                    <div class="flex flex-col items-center gap-1.5">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-white shadow-sm">
                            <svg class="h-4 w-4 text-[#581C87]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                            </svg>
                        </span>
                        <span class="text-[11px] font-medium text-gray-500">Disparador</span>
                    </div>

                    <svg class="h-4 w-4 shrink-0 text-purple-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                    </svg>

                    <div class="flex flex-col items-center gap-1.5">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-white shadow-sm">
                            <svg class="h-4 w-4 text-[#581C87]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 00-3 0m3 0a1.5 1.5 0 01-3 0m-9.75 0h9.75" />
                            </svg>
                        </span>
                        <span class="text-[11px] font-medium text-gray-500">Condición</span>
                    </div>

                    <svg class="h-4 w-4 shrink-0 text-purple-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                    </svg>

                    <div class="flex flex-col items-center gap-1.5">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-gradient-to-br from-indigo-700 to-fuchsia-600 shadow-sm">
                            <svg class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </span>
                        <span class="max-w-[5.5rem] text-center text-[11px] font-semibold text-[#581C87]">
                            {{ selectedAction.label }}
                        </span>
                    </div>
                </div>

                <Link
                    href="/automations/create"
                    class="mt-6 flex w-full items-center justify-center gap-1.5 rounded-md bg-gradient-to-r from-indigo-700 to-fuchsia-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:from-indigo-600 hover:to-fuchsia-500"
                >
                    Crear mi automatización
                    <span aria-hidden="true">→</span>
                </Link>
            </div>
        </Modal>

        <Modal :show="!!selectedRecipe" max-width="md" @close="closeRecipeModal">
            <div v-if="selectedRecipe" class="relative p-6">
                <button
                    type="button"
                    class="absolute right-4 top-4 rounded-full p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-600"
                    @click="closeRecipeModal"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>

                <div class="flex flex-wrap items-center gap-2">
                    <ProviderIcon :provider="selectedRecipe.trigger.provider" size="lg" />

                    <template v-for="action in selectedRecipe.actions" :key="action.provider + action.label">
                        <svg class="h-4 w-4 shrink-0 text-purple-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                        </svg>
                        <ProviderIcon :provider="action.provider" size="lg" />
                    </template>
                </div>

                <h2 class="mt-3 text-xl font-bold text-[#0B1440]">
                    {{ selectedRecipe.title }}
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    {{ selectedRecipe.description }}
                </p>

                <div class="mt-5 flex flex-wrap items-center justify-center gap-1 rounded-lg bg-purple-50 px-3 py-4">
                    <div class="flex flex-col items-center gap-1.5">
                        <ProviderIcon :provider="selectedRecipe.trigger.provider" size="md" class="ring-2 ring-white" />
                        <span class="max-w-[7rem] text-center text-[11px] font-medium text-gray-500">
                            {{ selectedRecipe.trigger.label }}
                        </span>
                    </div>

                    <template v-for="action in selectedRecipe.actions" :key="action.provider + action.label">
                        <svg class="h-4 w-4 shrink-0 text-purple-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                        </svg>

                        <div class="flex flex-col items-center gap-1.5">
                            <ProviderIcon :provider="action.provider" size="md" class="ring-2 ring-white" />
                            <span class="max-w-[7rem] text-center text-[11px] font-semibold text-[#581C87]">
                                {{ action.label }}
                            </span>
                        </div>
                    </template>
                </div>

                <div v-if="selectedRecipe.previewMessage" class="mt-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                        Así se ve el mensaje en {{ providerLabels[selectedRecipe.previewProvider] ?? selectedRecipe.previewProvider }}
                    </p>

                    <div class="mt-1.5 flex gap-2.5 rounded-lg border border-gray-100 bg-gray-50 p-3">
                        <ProviderIcon :provider="selectedRecipe.previewProvider" size="sm" class="mt-0.5 shrink-0" />
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-gray-900">
                                FlowHub
                                <span class="ml-1 text-xs font-normal text-gray-400">ahora</span>
                            </p>
                            <p class="text-sm text-gray-700">
                                {{ selectedRecipe.previewMessage }}
                            </p>
                        </div>
                    </div>

                    <p class="mt-2 text-xs text-gray-400">
                        Se arma solo, con los datos del issue que lo disparó.
                    </p>
                </div>

                <Link
                    href="/automations/create"
                    class="mt-6 flex w-full items-center justify-center gap-1.5 rounded-md bg-gradient-to-r from-indigo-700 to-fuchsia-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:from-indigo-600 hover:to-fuchsia-500"
                >
                    Crear mi automatización
                    <span aria-hidden="true">→</span>
                </Link>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
