<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { Link } from '@inertiajs/vue3';

defineProps({
    backgroundImage: {
        type: String,
        default: null,
    },
    logo: {
        type: String,
        default: null,
    },
    containerClass: {
        type: String,
        default: 'bg-gray-100',
    },
    neonModal: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <div
        class="flex min-h-screen flex-col items-center bg-cover bg-center pt-6 sm:justify-center sm:pt-0"
        :class="containerClass"
        :style="backgroundImage ? { backgroundImage: `url(${backgroundImage})` } : null"
    >
        <div>
            <Link href="/" class="flex flex-col items-center gap-2">
                <ApplicationLogo v-if="logo" :src="logo" class="h-20 w-auto" />
                <ApplicationLogo v-else class="h-72 w-72 text-indigo-800" />
            </Link>
        </div>

        <div
            class="mt-6 w-full overflow-hidden bg-white px-6 py-4 shadow-md sm:max-w-md sm:rounded-lg"
            :class="{ 'neon-modal': neonModal }"
        >
            <slot />
        </div>
    </div>
</template>

<style scoped>
.neon-modal {
    border: 1px solid rgba(192, 38, 211, 0.7);
    box-shadow:
        0 0 10px 2px rgba(147, 51, 234, 0.6),
        0 0 22px 6px rgba(192, 38, 211, 0.45);
}
</style>
