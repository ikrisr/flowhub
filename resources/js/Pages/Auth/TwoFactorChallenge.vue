<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Head, useForm } from '@inertiajs/vue3';

const form = useForm({
    code: '',
});

const submit = () => {
    form.post('/two-factor-challenge', {
        onFinish: () => {
            form.reset('code');
        },
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Verificación en dos pasos" />

        <div class="mb-6 text-center">
            <h1 class="text-xl font-semibold text-gray-900">
                Verificación en dos pasos
            </h1>

            <p class="mt-2 text-sm text-gray-600">
                Ingresá el código de 6 dígitos de Google Authenticator.
            </p>

            <p class="mt-1 text-xs text-gray-500">
                También podés utilizar uno de tus códigos de recuperación.
            </p>
        </div>

        <form @submit.prevent="submit">
            <div>
                <label
                    for="code"
                    class="block text-sm font-medium text-gray-700"
                >
                    Código de autenticación
                </label>

                <input
                    id="code"
                    v-model="form.code"
                    type="text"
                    autocomplete="one-time-code"
                    autofocus
                    placeholder="123456 o código de recuperación"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500"
                />

                <InputError
                    class="mt-2"
                    :message="form.errors.code"
                />
            </div>

            <PrimaryButton
                class="mt-5 flex w-full justify-center"
                :disabled="form.processing"
            >
                Verificar código
            </PrimaryButton>
        </form>

        <p class="mt-5 text-center text-xs text-gray-500">
            Este código cambia aproximadamente cada 30 segundos.
        </p>
    </GuestLayout>
</template>
