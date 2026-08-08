<script setup>
import GoogleLoginButton from '@/Components/GoogleLoginButton.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <Head title="Registrarse" />

    <div class="flex min-h-screen bg-white">
        <!-- Imagen con degradado -->
        <div class="relative hidden w-1/2 lg:block">
            <img
                src="/images/verify-email-bg.png"
                alt=""
                class="absolute inset-0 h-full w-full object-cover"
            />
            <div class="absolute inset-0 bg-gradient-to-r from-white/10 via-white/70 to-white" />
        </div>

        <!-- Modal de registro -->
        <div class="flex w-full flex-col items-center justify-center px-6 py-12 lg:w-1/2">
            <Link href="/" class="mb-6">
                <img src="/images/logoDerecha.png" alt="FlowHub" class="h-24 w-auto" />
            </Link>

            <div class="neon-modal w-full max-w-md overflow-hidden bg-white px-6 py-4 sm:rounded-lg">
                <form @submit.prevent="submit">
                    <div>
                        <InputLabel for="name" value="Nombre" />

                        <TextInput
                            id="name"
                            type="text"
                            class="mt-1 block w-full"
                            v-model="form.name"
                            required
                            autofocus
                            autocomplete="name"
                        />

                        <InputError class="mt-2" :message="form.errors.name" />
                    </div>

                    <div class="mt-4">
                        <InputLabel for="email" value="Correo electrónico" />

                        <TextInput
                            id="email"
                            type="email"
                            class="mt-1 block w-full"
                            v-model="form.email"
                            required
                            autocomplete="username"
                        />

                        <InputError class="mt-2" :message="form.errors.email" />
                    </div>

                    <div class="mt-4">
                        <InputLabel for="password" value="Contraseña" />

                        <TextInput
                            id="password"
                            type="password"
                            class="mt-1 block w-full"
                            v-model="form.password"
                            required
                            autocomplete="new-password"
                        />

                        <InputError class="mt-2" :message="form.errors.password" />
                    </div>

                    <div class="mt-4">
                        <InputLabel
                            for="password_confirmation"
                            value="Confirmar contraseña"
                        />

                        <TextInput
                            id="password_confirmation"
                            type="password"
                            class="mt-1 block w-full"
                            v-model="form.password_confirmation"
                            required
                            autocomplete="new-password"
                        />

                        <InputError
                            class="mt-2"
                            :message="form.errors.password_confirmation"
                        />
                    </div>

                    <div class="mt-4 flex items-center justify-end">
                        <Link
                            :href="route('login')"
                            class="rounded-md text-sm text-gray-600 underline hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                        >
                            ¿Ya tienes cuenta?
                        </Link>

                        <PrimaryButton
                            class="ms-4 register-btn"
                            :class="{ 'opacity-25': form.processing }"
                            :disabled="form.processing"
                        >
                            Registrarse
                        </PrimaryButton>
                    </div>
                </form>

                <div class="my-4 flex items-center gap-3 text-xs text-gray-400">
                    <div class="h-px flex-1 bg-gray-200" />
                    o
                    <div class="h-px flex-1 bg-gray-200" />
                </div>

                <GoogleLoginButton label="Registrarse con Google" />
            </div>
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

:deep(.register-btn) {
    background-color: #581c87 !important;
}

:deep(.register-btn:hover),
:deep(.register-btn:focus) {
    background-color: #6b21a8 !important;
}
</style>
