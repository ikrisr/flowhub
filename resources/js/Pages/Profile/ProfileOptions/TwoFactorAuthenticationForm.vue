<script setup>
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps({
    enabled: {
        type: Boolean,
        default: false,
    },
    pending: {
        type: Boolean,
        default: false,
    },
    qrCode: {
        type: String,
        default: null,
    },
    secret: {
        type: String,
        default: null,
    },
    recoveryCodes: {
        type: Array,
        default: () => [],
    },
});

const enableForm = useForm({});

const confirmForm = useForm({
    code: '',
});

const disableForm = useForm({});

const recoveryForm = useForm({});

const enableTwoFactor = () => {
    enableForm.post('/two-factor-authentication', {
        preserveScroll: true,
    });
};

const confirmTwoFactor = () => {
    confirmForm.post('/confirmed-two-factor-authentication', {
        preserveScroll: true,
        onSuccess: () => {
            confirmForm.reset();
        },
    });
};

const disableTwoFactor = () => {
    disableForm.delete('/two-factor-authentication', {
        preserveScroll: true,
    });
};

const regenerateRecoveryCodes = () => {
    recoveryForm.post('/two-factor-recovery-codes', {
        preserveScroll: true,
    });
};
</script>

<template>
    <section>
        <header>
            <h2 class="text-lg font-medium text-gray-900">
                Autenticación en dos pasos
            </h2>

            <p class="mt-1 text-sm text-gray-600">
                Protegé tu cuenta con un código adicional generado por
                Google Authenticator u otra aplicación compatible con TOTP.
            </p>
        </header>

        <!-- 2FA DESACTIVADO -->
        <div v-if="!enabled && !pending" class="mt-6">
            <div
                class="rounded-lg border border-gray-200 bg-gray-50 p-4"
            >
                <p class="text-sm font-medium text-gray-800">
                    El 2FA está desactivado
                </p>

                <p class="mt-1 text-sm text-gray-600">
                    Al activarlo, además de tu contraseña necesitarás un
                    código temporal para iniciar sesión.
                </p>
            </div>

            <PrimaryButton
                class="mt-4"
                :disabled="enableForm.processing"
                @click="enableTwoFactor"
            >
                Activar autenticación en dos pasos
            </PrimaryButton>
        </div>

        <!-- CONFIGURACIÓN PENDIENTE -->
        <div v-else-if="pending" class="mt-6 space-y-5">
            <div
                class="rounded-lg border border-purple-200 bg-purple-50 p-4"
            >
                <p class="font-medium text-[#581C87]">
                    Configurá tu aplicación de autenticación
                </p>

                <p class="mt-1 text-sm text-gray-700">
                    Escaneá el código QR con Google Authenticator y luego
                    escribí el código de 6 dígitos que aparece en la aplicación.
                </p>
            </div>

            <div
                v-if="qrCode"
                class="flex justify-center rounded-lg border bg-white p-5"
            >
                <img
                    :src="qrCode"
                    alt="Código QR para configurar autenticación en dos pasos"
                    class="h-56 w-56"
                />
            </div>

            <div v-if="secret">
                <p class="text-sm font-medium text-gray-700">
                    Clave de configuración manual
                </p>

                <code
                    class="mt-2 block break-all rounded-md bg-gray-100 p-3 text-sm text-gray-700"
                >
                    {{ secret }}
                </code>

                <p class="mt-1 text-xs text-gray-500">
                    Usá esta clave únicamente si no podés escanear el QR.
                </p>
            </div>

            <form @submit.prevent="confirmTwoFactor">
                <label
                    for="two-factor-code"
                    class="block text-sm font-medium text-gray-700"
                >
                    Código de verificación
                </label>

                <input
                    id="two-factor-code"
                    v-model="confirmForm.code"
                    type="text"
                    inputmode="numeric"
                    autocomplete="one-time-code"
                    maxlength="6"
                    placeholder="123456"
                    class="mt-1 block w-full max-w-xs rounded-md border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500"
                />

                <InputError
                    class="mt-2"
                    :message="confirmForm.errors.code"
                />

                <div class="mt-4 flex flex-wrap gap-3">
                    <PrimaryButton
                        :disabled="confirmForm.processing"
                    >
                        Confirmar y activar
                    </PrimaryButton>

                    <SecondaryButton
                        type="button"
                        :disabled="disableForm.processing"
                        @click="disableTwoFactor"
                    >
                        Cancelar
                    </SecondaryButton>
                </div>
            </form>
        </div>

        <!-- 2FA ACTIVADO -->
        <div v-else class="mt-6 space-y-5">
            <div
                class="rounded-lg border border-green-200 bg-green-50 p-4"
            >
                <p class="font-medium text-green-700">
                    Autenticación en dos pasos activada
                </p>

                <p class="mt-1 text-sm text-green-700">
                    Tu cuenta solicitará un código adicional al iniciar sesión.
                </p>
            </div>

            <div v-if="recoveryCodes.length">
                <h3 class="text-sm font-semibold text-gray-800">
                    Códigos de recuperación
                </h3>

                <p class="mt-1 text-sm text-gray-600">
                    Guardalos en un lugar seguro. Cada código puede usarse una
                    sola vez si perdés acceso a tu aplicación de autenticación.
                </p>

                <div
                    class="mt-3 grid gap-2 rounded-lg bg-gray-100 p-4 sm:grid-cols-2"
                >
                    <code
                        v-for="code in recoveryCodes"
                        :key="code"
                        class="rounded bg-white px-3 py-2 text-sm text-gray-700"
                    >
                        {{ code }}
                    </code>
                </div>

                <SecondaryButton
                    class="mt-3"
                    :disabled="recoveryForm.processing"
                    @click="regenerateRecoveryCodes"
                >
                    Generar nuevos códigos
                </SecondaryButton>
            </div>

            <div class="border-t pt-5">
                <p class="text-sm text-gray-600">
                    Si desactivás el 2FA, dejarás de necesitar un código
                    adicional para iniciar sesión.
                </p>

                <button
                    type="button"
                    class="mt-3 rounded-md bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-500 disabled:opacity-50"
                    :disabled="disableForm.processing"
                    @click="disableTwoFactor"
                >
                    Desactivar 2FA
                </button>
            </div>
        </div>
    </section>
</template>
