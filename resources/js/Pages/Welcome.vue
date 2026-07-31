<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    canLogin: {
        type: Boolean,
    },
    canRegister: {
        type: Boolean,
    },
});

const providers = [
    { name: 'GitHub', color: 'bg-gray-900' },
    { name: 'Discord', color: 'bg-indigo-500' },
    { name: 'Google', color: 'bg-red-500' },
    { name: 'Y más pronto', color: 'bg-gray-300 text-gray-600' },
];

const steps = [
    {
        title: 'Conecta tus apps',
        text: 'Autoriza tus cuentas de GitHub, Discord, Google y más mediante OAuth, con permisos limitados a lo necesario.',
    },
    {
        title: 'Define la regla',
        text: 'Elige un disparador, agrega condiciones opcionales y encadena una o varias acciones entre tus servicios.',
    },
    {
        title: 'FlowHub trabaja por ti',
        text: 'Un worker asíncrono ejecuta la cadena en segundo plano, con reintentos automáticos si algo falla.',
    },
];

const features = [
    {
        title: 'Disparadores',
        text: 'Webhooks de eventos o automatizaciones programadas por horario.',
    },
    {
        title: 'Condiciones',
        text: 'Filtros opcionales que deciden si la cadena de acciones debe continuar o detenerse.',
    },
    {
        title: 'Acciones encadenadas',
        text: 'Ejecuta una o varias acciones en orden contra las APIs de tus servicios conectados.',
    },
    {
        title: 'Bitácora de ejecuciones',
        text: 'Consulta el historial de cada automatización: qué entró, qué pasó, y el detalle de cualquier error.',
    },
];
</script>

<template>
    <Head title="Bienvenido" />

    <div class="min-h-screen bg-white text-gray-900">
        <header class="sticky top-0 z-10 border-b border-gray-200 bg-white/90 backdrop-blur">
            <div class="mx-auto flex max-w-6xl items-center justify-between px-6 py-4">
                <div class="flex items-center gap-2">
                    <ApplicationLogo class="h-8 w-8 text-indigo-600" />
                    <span class="text-lg font-semibold">FlowHub</span>
                </div>

                <nav class="flex items-center gap-4 text-sm">
                    <template v-if="$page.props.auth.user">
                        <Link
                            :href="route('dashboard')"
                            class="rounded-md bg-indigo-600 px-4 py-2 font-medium text-white hover:bg-indigo-500"
                        >
                            Mis automatizaciones
                        </Link>
                    </template>
                    <template v-else>
                        <Link v-if="canLogin" :href="route('login')" class="text-gray-600 hover:text-gray-900">
                            Iniciar sesión
                        </Link>
                        <Link
                            v-if="canRegister"
                            :href="route('register')"
                            class="rounded-md bg-indigo-600 px-4 py-2 font-medium text-white hover:bg-indigo-500"
                        >
                            Registrarse
                        </Link>
                    </template>
                </nav>
            </div>
        </header>

        <!-- Hero -->
        <section class="bg-gradient-to-b from-indigo-50 to-white">
            <div class="mx-auto grid max-w-6xl items-center gap-12 px-6 py-20 lg:grid-cols-2">
                <div>
                    <span
                        class="inline-block rounded-full bg-indigo-100 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-indigo-700"
                    >
                        Automatización de apps
                    </span>
                    <h1 class="mt-4 text-4xl font-bold leading-tight tracking-tight text-gray-900 sm:text-5xl">
                        Conecta tus apps.<br />
                        Automatiza el resto.
                    </h1>
                    <p class="mt-5 max-w-lg text-lg text-gray-600">
                        FlowHub integra tus servicios favoritos con reglas del tipo
                        <span class="font-medium text-gray-900">"cuando ocurra X, entonces haz Y"</span>,
                        y las ejecuta por ti de forma asíncrona, sin que tengas que hacer nada manual.
                    </p>
                    <div class="mt-8 flex flex-wrap gap-4" v-if="!$page.props.auth.user">
                        <Link
                            v-if="canRegister"
                            :href="route('register')"
                            class="rounded-md bg-indigo-600 px-6 py-3 font-medium text-white shadow-sm hover:bg-indigo-500"
                        >
                            Crear cuenta gratis
                        </Link>
                        <Link
                            v-if="canLogin"
                            :href="route('login')"
                            class="rounded-md border border-gray-300 px-6 py-3 font-medium text-gray-700 hover:bg-gray-50"
                        >
                            Ya tengo cuenta
                        </Link>
                    </div>

                    <div class="mt-10">
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">
                            Conecta con tus apps favoritas
                        </p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <span
                                v-for="provider in providers"
                                :key="provider.name"
                                class="inline-flex items-center gap-2 rounded-full border border-gray-200 bg-white px-3 py-1.5 text-sm font-medium text-gray-700 shadow-sm"
                            >
                                <span class="h-2 w-2 rounded-full" :class="provider.color" />
                                {{ provider.name }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Flow mockup -->
                <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-xl">
                    <div class="flex items-center gap-3 rounded-lg border border-gray-200 bg-gray-50 p-4">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-600">
                            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                <path d="M11 2 3 11h5l-1 7 8-9h-5l1-7Z" />
                            </svg>
                        </span>
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Disparador</p>
                            <p class="text-sm font-medium text-gray-900">Nuevo issue en GitHub</p>
                        </div>
                    </div>

                    <div class="ml-[1.15rem] h-6 w-px bg-gray-300" />

                    <div class="flex items-center gap-3 rounded-lg border border-gray-200 bg-gray-50 p-4">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-blue-600">
                            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                <path
                                    fill-rule="evenodd"
                                    d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm1-5a1 1 0 1 1-2 0 1 1 0 0 1 2 0Zm-1-8a2.5 2.5 0 0 0-2.45 2h1.53a1 1 0 1 1 1.4 1.32c-.6.35-1.48.99-1.48 2.18h1.5c0-.55.32-.8.79-1.1A2.5 2.5 0 0 0 10 5Z"
                                    clip-rule="evenodd"
                                />
                            </svg>
                        </span>
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Condición</p>
                            <p class="text-sm font-medium text-gray-900">La etiqueta es "urgente"</p>
                        </div>
                    </div>

                    <div class="ml-[1.15rem] h-6 w-px bg-gray-300" />

                    <div class="flex items-center gap-3 rounded-lg border border-gray-200 bg-gray-50 p-4">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-600">
                            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                <path
                                    fill-rule="evenodd"
                                    d="M3 10a1 1 0 0 1 1-1h9.586L10.293 5.707a1 1 0 1 1 1.414-1.414l5 5a1 1 0 0 1 0 1.414l-5 5a1 1 0 0 1-1.414-1.414L13.586 11H4a1 1 0 0 1-1-1Z"
                                    clip-rule="evenodd"
                                />
                            </svg>
                        </span>
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Acción</p>
                            <p class="text-sm font-medium text-gray-900">Enviar mensaje a Discord</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Cómo funciona -->
        <section class="mx-auto max-w-6xl px-6 py-20">
            <h2 class="text-center text-2xl font-bold text-gray-900 sm:text-3xl">Cómo funciona</h2>
            <div class="mt-12 grid gap-10 sm:grid-cols-3">
                <div v-for="(step, index) in steps" :key="step.title" class="text-center sm:text-left">
                    <span
                        class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-indigo-600 text-sm font-semibold text-white"
                    >
                        {{ index + 1 }}
                    </span>
                    <h3 class="mt-4 font-semibold text-gray-900">{{ step.title }}</h3>
                    <p class="mt-2 text-sm text-gray-600">{{ step.text }}</p>
                </div>
            </div>
        </section>

        <!-- Features -->
        <section class="bg-gray-50 py-20">
            <div class="mx-auto max-w-6xl px-6">
                <h2 class="text-center text-2xl font-bold text-gray-900 sm:text-3xl">
                    Un motor de automatización con todas las de la ley
                </h2>
                <div class="mt-12 grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
                    <div
                        v-for="feature in features"
                        :key="feature.title"
                        class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm"
                    >
                        <h3 class="font-semibold text-gray-900">{{ feature.title }}</h3>
                        <p class="mt-2 text-sm text-gray-600">{{ feature.text }}</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- CTA -->
        <section class="mx-auto max-w-6xl px-6 py-20 text-center" v-if="!$page.props.auth.user">
            <h2 class="text-2xl font-bold text-gray-900 sm:text-3xl">¿Listo para automatizar tu trabajo?</h2>
            <p class="mx-auto mt-3 max-w-md text-gray-600">
                Crea tu cuenta gratis y conecta tu primera aplicación en minutos.
            </p>
            <Link
                v-if="canRegister"
                :href="route('register')"
                class="mt-8 inline-block rounded-md bg-indigo-600 px-6 py-3 font-medium text-white shadow-sm hover:bg-indigo-500"
            >
                Crear cuenta gratis
            </Link>
        </section>

        <footer class="border-t border-gray-200 py-8">
            <div class="mx-auto max-w-6xl px-6 text-sm text-gray-500">
                FlowHub — proyecto de ISW-811, Aplicaciones Web utilizando Software Libre (UTN)
            </div>
        </footer>
    </div>
</template>
