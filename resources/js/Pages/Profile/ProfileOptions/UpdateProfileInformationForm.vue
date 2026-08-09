<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const user = usePage().props.auth.user;

const form = useForm({
    name: user.name,
    email: user.email,
});

const showSuccessModal = ref(false);

watch(
    () => form.recentlySuccessful,
    (value) => {
        if (value) {
            showSuccessModal.value = true;
        }
    },
);
</script>

<template>
    <section>
        <header>
            <h2 class="text-lg font-medium text-gray-900">
                Información del perfil
            </h2>

            <p class="mt-1 text-sm text-gray-600">
                Actualiza la información de tu perfil y tu dirección de correo electrónico.
            </p>
        </header>

        <form
            @submit.prevent="form.patch(route('profile.update'))"
            class="mt-6 space-y-6"
        >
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

            <div>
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

            <div v-if="mustVerifyEmail && user.email_verified_at === null">
                <p class="mt-2 text-sm text-gray-800">
                    Tu dirección de correo electrónico no está verificada.
                    <Link
                        :href="route('verification.send')"
                        method="post"
                        as="button"
                        class="rounded-md text-sm text-gray-600 underline hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                    >
                        Haz clic aquí para reenviar el correo de verificación.
                    </Link>
                </p>

                <div
                    v-show="status === 'verification-link-sent'"
                    class="mt-2 text-sm font-medium text-green-600"
                >
                    Se ha enviado un nuevo enlace de verificación a tu correo electrónico.
                </div>
            </div>

            <div class="flex items-center gap-4">
                <PrimaryButton class="save-btn" :disabled="form.processing">
                    {{ form.processing ? 'Guardando...' : 'Guardar' }}
                </PrimaryButton>
            </div>
        </form>

        <Modal :show="showSuccessModal" max-width="sm" @close="showSuccessModal = false">
            <div class="p-6 text-center">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-green-100">
                    <svg class="h-6 w-6 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                    </svg>
                </div>

                <h3 class="mt-4 text-lg font-medium text-gray-900">
                    Usuario actualizado con éxito
                </h3>

                <p class="mt-1 text-sm text-gray-500">
                    Tu información de perfil se guardó correctamente.
                </p>

                <div class="mt-6">
                    <PrimaryButton class="save-btn" @click="showSuccessModal = false">
                        Aceptar
                    </PrimaryButton>
                </div>
            </div>
        </Modal>
    </section>
</template>

<style scoped>
:deep(.save-btn) {
    background-color: #581c87 !important;
}

:deep(.save-btn:disabled) {
    background-color: #a78bfa !important;
    cursor: not-allowed;
}

:deep(.save-btn:hover),
:deep(.save-btn:focus) {
    background-color: #6b21a8 !important;
}
</style>
