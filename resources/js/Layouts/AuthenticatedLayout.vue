<script setup>
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import { Link } from '@inertiajs/vue3';
import { ref } from 'vue';

const mobileMenuOpen = ref(false);
const catalogMenuOpen = ref(false);
</script>

<template>
    <div>
        <div class="min-h-screen bg-white">
            <nav class="border-b border-gray-100 bg-white">
                <div class="flex h-16 items-center gap-3 px-4 sm:px-6 lg:px-8">
                    <!-- Menú  -->
                    <button
                        type="button"
                        class="shrink-0 rounded-md p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-600 focus:outline-none"
                        :aria-expanded="mobileMenuOpen"
                        aria-label="Abrir menú"
                        @click="mobileMenuOpen = !mobileMenuOpen"
                    >
                        <svg v-if="!mobileMenuOpen" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                        <svg v-else class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>

                    <!-- Logo -->
                    <Link :href="route('dashboard')" class="flex shrink-0 items-center">
                        <img src="/images/logoDerecha.png" alt="FlowHub Automation" class="h-10 w-auto" />
                    </Link>

                    <!-- Buscador -->
                    <div class="hidden flex-1 sm:block sm:max-w-md">
                        <div class="relative">
                            <svg
                                class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="2"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M21 21l-4.35-4.35M11 19a8 8 0 1 1 0-16 8 8 0 0 1 0 16Z"
                                />
                            </svg>
                            <input
                                type="text"
                                placeholder="Buscar apps y automatizaciones..."
                                class="w-full rounded-md border-gray-300 bg-gray-50 py-2 pl-9 pr-3 text-sm focus:border-indigo-500 focus:bg-white focus:ring-indigo-500"
                            />
                        </div>
                    </div>

                    <div class="ml-auto flex shrink-0 items-center gap-2">
                        <!-- Ayuda (solo visual) -->
                        <button
                            type="button"
                            class="hidden items-center gap-1.5 rounded-md px-3 py-2 text-sm font-medium text-gray-500 hover:bg-gray-100 hover:text-gray-700 sm:inline-flex"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M9.09 9a3 3 0 1 1 5.82 1c0 2-3 2-3 4M12 17h.01M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Z"
                                />
                            </svg>
                            Ayuda
                        </button>

                        <!-- Descubrir apps (solo visual) -->
                        <button
                            type="button"
                            class="hidden rounded-md bg-fuchsia-50 px-3 py-2 text-sm font-medium text-fuchsia-700 hover:bg-fuchsia-100 sm:inline-flex"
                        >
                            Descubrir apps
                        </button>

                        <!-- Perfil -->
                        <Dropdown align="right" width="48">
                            <template #trigger>
                                <span class="inline-flex rounded-md">
                                    <button
                                        type="button"
                                        class="inline-flex items-center rounded-md border border-transparent bg-white px-3 py-2 text-sm font-medium leading-4 text-gray-500 transition duration-150 ease-in-out hover:text-gray-700 focus:outline-none"
                                    >
                                        {{ $page.props.auth.user.name }}

                                        <svg
                                            class="-me-0.5 ms-2 h-4 w-4"
                                            xmlns="http://www.w3.org/2000/svg"
                                            viewBox="0 0 20 20"
                                            fill="currentColor"
                                        >
                                            <path
                                                fill-rule="evenodd"
                                                d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                                clip-rule="evenodd"
                                            />
                                        </svg>
                                    </button>
                                </span>
                            </template>

                            <template #content>
                                <DropdownLink :href="route('profile.edit')"> Perfil </DropdownLink>
                                <DropdownLink :href="route('logout')" method="post" as="button">
                                    Cerrar sesión
                                </DropdownLink>
                            </template>
                        </Dropdown>
                    </div>
                </div>
            </nav>

            <!-- Fondo oscuro -->
            <div
                v-show="mobileMenuOpen"
                class="fixed inset-0 z-40 bg-black/30 transition-opacity"
                @click="mobileMenuOpen = false"
            />

            <!-- Menú lateral -->
            <div
                class="fixed inset-y-0 left-0 z-50 flex w-64 transform flex-col bg-white shadow-lg transition-transform duration-300 ease-in-out"
                :class="mobileMenuOpen ? 'translate-x-0' : '-translate-x-full'"
            >
                <div class="flex items-center justify-between border-b border-gray-100 px-4 py-4">
                    <img src="/images/logoDerecha.png" alt="FlowHub Automation" class="h-14 w-auto" />

                    <button
                        type="button"
                        class="rounded-md p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-600 focus:outline-none"
                        aria-label="Cerrar menú"
                        @click="mobileMenuOpen = false"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="flex-1 space-y-1 px-4 py-3">
                    <Link
                        :href="route('dashboard')"
                        class="flex items-center gap-3 rounded-md px-3 py-2 text-base font-medium text-gray-700 hover:bg-fuchsia-50 hover:text-fuchsia-700"
                        @click="mobileMenuOpen = false"
                    >
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                        </svg>
                        Dashboard
                    </Link>

                    <Link
                        :href="route('automations.index')"
                        class="flex items-center gap-3 rounded-md px-3 py-2 text-base font-medium text-gray-700 hover:bg-fuchsia-50 hover:text-fuchsia-700"
                        @click="mobileMenuOpen = false"
                    >
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7Z" />
                        </svg>
                        Automatizaciones
                    </Link>

                    <Link
                        :href="route('history.index')"
                        class="flex items-center gap-3 rounded-md px-3 py-2 text-base font-medium text-gray-700 hover:bg-fuchsia-50 hover:text-fuchsia-700"
                        @click="mobileMenuOpen = false"
                    >
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        Historial
                    </Link>

                    <!-- Catálogos (submenú) -->
                    <button
                        type="button"
                        class="flex w-full items-center gap-3 rounded-md px-3 py-2 text-left text-base font-medium text-gray-700 hover:bg-fuchsia-50 hover:text-fuchsia-700"
                        :aria-expanded="catalogMenuOpen"
                        @click="catalogMenuOpen = !catalogMenuOpen"
                    >
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM14 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zM14 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z" />
                        </svg>
                        <span class="flex-1">Catálogos</span>
                        <svg
                            class="h-4 w-4 shrink-0 transition-transform duration-200"
                            :class="{ 'rotate-180': catalogMenuOpen }"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="2"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <div v-show="catalogMenuOpen" class="ml-6 space-y-1 border-l border-gray-100 pl-3">
                        <Link
                            :href="route('catalog.triggers')"
                            class="flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium text-gray-600 hover:bg-fuchsia-50 hover:text-fuchsia-700"
                            @click="mobileMenuOpen = false"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                            </svg>
                            Disparadores
                        </Link>

                        <Link
                            :href="route('catalog.actions')"
                            class="flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium text-gray-600 hover:bg-fuchsia-50 hover:text-fuchsia-700"
                            @click="mobileMenuOpen = false"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7Z" />
                            </svg>
                            Acciones
                        </Link>
                    </div>

                    <Link
                        :href="route('connections.index')"
                        class="flex items-center gap-3 rounded-md px-3 py-2 text-base font-medium text-gray-700 hover:bg-fuchsia-50 hover:text-fuchsia-700"
                        @click="mobileMenuOpen = false"
                    >
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 010 5.656l-3 3a4 4 0 01-5.656-5.656l1.5-1.5M10.172 13.828a4 4 0 010-5.656l3-3a4 4 0 015.656 5.656l-1.5 1.5" />
                        </svg>
                        Conexiones
                    </Link>
                </div>

                <div class="border-t border-gray-100 px-4 py-3">
                    <Link
                        :href="route('logout')"
                        method="post"
                        as="button"
                        class="flex w-full items-center gap-3 rounded-md px-3 py-2 text-left text-base font-medium text-gray-700 hover:bg-fuchsia-50 hover:text-fuchsia-700"
                        @click="mobileMenuOpen = false"
                    >
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                        Cerrar sesión
                    </Link>
                </div>
            </div>

            <!-- Page Heading -->
            <header class="bg-white" v-if="$slots.header">
                <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                    <slot name="header" />
                </div>
            </header>

            <!-- Page Content -->
            <main>
                <slot />
            </main>
        </div>
    </div>
</template>
