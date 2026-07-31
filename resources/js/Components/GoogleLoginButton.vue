<script setup>
defineProps({
    label: {
        type: String,
        default: 'Continuar con Google',
    },
});
</script>

<template>
    <a
        :href="route('auth.google.redirect')"
        class="flex w-full items-center justify-center gap-2 rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm transition hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
    >
        <svg class="h-4 w-4" viewBox="0 0 24 24">
            <path
                fill="#4285F4"
                d="M23.49 12.27c0-.82-.07-1.42-.22-2.05H12v3.93h6.55c-.13 1.03-.85 2.6-2.44 3.65l-.02.15 3.55 2.72.25.02c2.26-2.06 3.56-5.09 3.56-8.42z"
            />
            <path
                fill="#34A853"
                d="M12 24c3.24 0 5.95-1.06 7.94-2.87l-3.78-2.89c-1.01.7-2.37 1.19-4.16 1.19-3.18 0-5.87-2.09-6.83-4.97l-.14.01-3.7 2.83-.05.13C3.25 21.3 7.31 24 12 24z"
            />
            <path
                fill="#FBBC05"
                d="M5.17 14.46A7.16 7.16 0 0 1 4.8 12c0-.85.15-1.68.36-2.46L5.16 9.4 1.4 6.5l-.12.06A11.98 11.98 0 0 0 0 12c0 1.93.46 3.76 1.28 5.38l3.89-2.92z"
            />
            <path
                fill="#EA4335"
                d="M12 4.77c2.26 0 3.79.97 4.66 1.79l3.4-3.32C17.94 1.19 15.24 0 12 0 7.31 0 3.25 2.7 1.28 6.62l3.88 2.92c.97-2.88 3.66-4.77 6.84-4.77z"
            />
        </svg>
        {{ label }}
    </a>
</template>
