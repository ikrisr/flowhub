<script setup>
import ProviderIcon from '@/Components/ProviderIcon.vue';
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
    { name: 'GitHub', provider: 'github' },
    { name: 'Discord', provider: 'discord' },
    { name: 'Google', provider: 'google' },
    { name: 'Slack', provider: 'slack' },
    { name: 'LinkedIn', provider: 'linkedin' },
    { name: 'Gmail', provider: 'gmail' },
    { name: 'Google Calendar', provider: 'google_calendar' },
    { name: 'Y más pronto', provider: null },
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
        title: 'Automatizaciones programadas',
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
                <div class="flex items-center">
                    <img src="/images/logoimg.png" alt="FlowHub" class="h-10 w-auto" />
                </div>

                <nav class="flex items-center gap-4 text-sm">
                    <template v-if="$page.props.auth.user">
                        <Link
                            :href="route('dashboard')"
                            class="rounded-md bg-gradient-to-r from-indigo-700 to-fuchsia-600 px-4 py-2 font-medium text-white shadow-sm hover:from-indigo-600 hover:to-fuchsia-500"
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
                            class="rounded-md bg-gradient-to-r from-indigo-700 to-fuchsia-600 px-4 py-2 font-medium text-white shadow-sm hover:from-indigo-600 hover:to-fuchsia-500"
                        >
                            Registrarse
                        </Link>
                    </template>
                </nav>
            </div>
        </header>

        <!-- Hero -->
        <section class="bg-white">
            <div class="mx-auto grid max-w-6xl items-center gap-12 px-6 py-20 lg:grid-cols-2">
                <div>
                    <span
                        class="inline-block rounded-full bg-fuchsia-100 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-fuchsia-700"
                    >
                        Automatización de apps
                    </span>
                    <h1 class="mt-4 text-4xl font-bold leading-tight tracking-tight text-[#0B1440] sm:text-5xl">
                        Conecta tus apps,<br />
                        Automatiza el resto
                    </h1>
                    <p class="mt-5 max-w-lg text-lg text-gray-600">
                        FlowHub integra tus servicios favoritos y automáticamente ejecuta las acciones que definas
                        <span class="font-medium text-gray-900">"manda un mensaje por el canal de Discord si se crea un nuevo issue en GitHub"</span>,
                        y las ejecuta por ti de forma asíncrona.
                    </p>
                    <div class="mt-8 flex flex-wrap gap-4" v-if="!$page.props.auth.user">
                        <Link
                            v-if="canRegister"
                            :href="route('register')"
                            class="neon-btn rounded-md border border-gray-300 bg-white px-6 py-3 font-medium text-gray-900"
                        >
                            Crear cuenta gratis
                        </Link>
                        <Link
                            v-if="canLogin"
                            :href="route('login')"
                            class="neon-btn rounded-md border border-gray-300 bg-white px-6 py-3 font-medium text-gray-900"
                        >
                            Ya tengo cuenta
                        </Link>
                    </div>

                    <div class="mt-10">
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">
                            Conecta con tus apps favoritas
                        </p>
                        <div class="mt-3 flex flex-wrap gap-3">
                            <span
                                v-for="provider in providers"
                                :key="provider.name"
                                class="provider-pill inline-flex items-center gap-2 rounded-full border border-fuchsia-400/60 bg-white px-3 py-1.5 text-sm font-medium text-gray-700"
                            >
                                <ProviderIcon v-if="provider.provider" :provider="provider.provider" size="xs" />
                                <span v-else class="h-2 w-2 rounded-full bg-gray-300" />
                                {{ provider.name }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Logo -->
                <div class="flex items-center justify-center">
                    <img src="/images/logo.png" alt="FlowHub Automation" class="h-auto w-full max-w-sm" />
                </div>
            </div>
        </section>

        <!-- Cómo funciona -->
        <section class="mx-auto max-w-6xl px-6 py-20">
            <h2 class="text-center text-2xl font-bold text-[#0B1440] sm:text-3xl">¿Cómo funciona?</h2>
            <div class="mt-12 grid gap-10 sm:grid-cols-3">
                <div
                    v-for="(step, index) in steps"
                    :key="step.title"
                    class="rounded-xl border border-gray-200 p-6 text-center shadow-sm transition-transform duration-300 hover:scale-105 hover:shadow-md sm:text-left"
                >
                    <span
                        class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-gradient-to-br from-indigo-700 to-fuchsia-600 text-sm font-semibold text-white"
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
                <h2 class="text-center text-2xl font-bold text-[#0B1440] sm:text-3xl">
                    Automatiza sin límites
                </h2>
                <div class="mt-12 grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
                    <div
                        v-for="(feature, index) in features"
                        :key="feature.title"
                        class="feature-card rounded-xl border border-purple-400 bg-white p-6 shadow-sm transition-transform duration-300 hover:shadow-md"
                        :style="{ animationDelay: `${index * 0.3}s` }"
                    >
                        <h3 class="font-semibold text-gray-900">{{ feature.title }}</h3>
                        <p class="mt-2 text-sm text-gray-600">{{ feature.text }}</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- CTA -->
        <section class="mx-auto max-w-6xl px-6 py-20 text-center" v-if="!$page.props.auth.user">
            <h2 class="text-2xl font-bold text-[#0B1440] sm:text-3xl">¿Listo para automatizar tu trabajo?</h2>
            <p class="mx-auto mt-3 max-w-md text-gray-600">
                Crea tu cuenta gratis y conecta tu primera aplicación en minutos.
            </p>
            <Link
                v-if="canRegister"
                :href="route('register')"
                class="mt-8 inline-block rounded-md bg-gradient-to-r from-indigo-700 to-fuchsia-600 px-6 py-3 font-medium text-white shadow-sm hover:from-indigo-600 hover:to-fuchsia-500"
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

<style scoped>
.neon-btn {
    transition:
        box-shadow 0.3s ease,
        transform 0.3s ease,
        border-color 0.3s ease;
}

.neon-btn:hover {
    border-color: transparent;
    transform: translateY(-2px);
    box-shadow:
        0 0 10px 2px rgba(79, 70, 229, 0.75),
        0 0 18px 4px rgba(217, 70, 239, 0.65);
}

.provider-pill {
    box-shadow:
        0 0 6px 1px rgba(79, 70, 229, 0.55),
        0 0 12px 2px rgba(217, 70, 239, 0.45);
}

.feature-card {
    animation: feature-float 3.5s ease-in-out infinite;
}

@keyframes feature-float {
    0%,
    100% {
        transform: translateY(0);
    }
    50% {
        transform: translateY(-6px);
    }
}
</style>
