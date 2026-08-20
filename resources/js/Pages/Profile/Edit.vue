<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DeleteUserForm from './ProfileOptions/DeleteUserForm.vue';
import TwoFactorAuthenticationForm from './ProfileOptions/TwoFactorAuthenticationForm.vue';
import UpdatePasswordForm from './ProfileOptions/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './ProfileOptions/UpdateProfileInformationForm.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },

    status: {
        type: String,
    },

    twoFactorEnabled: {
        type: Boolean,
        default: false,
    },

    twoFactorPending: {
        type: Boolean,
        default: false,
    },

    twoFactorQrCode: {
        type: String,
        default: null,
    },

    twoFactorSecret: {
        type: String,
        default: null,
    },

    twoFactorRecoveryCodes: {
        type: Array,
        default: () => [],
    },
});
</script>

<template>
    <Head title="Perfil" />

    <AuthenticatedLayout>
        <template #header>
            <h2
                class="text-xl font-semibold leading-tight text-[#581C87]"
            >
                Perfil
            </h2>
        </template>

        <div class="py-12">
            <div
                class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8"
            >
                <div
                    v-if="status"
                    class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm font-medium text-green-700"
                >
                    {{ status }}
                </div>

                <div
                    class="bg-white p-4 shadow sm:rounded-lg sm:p-8"
                >
                    <UpdateProfileInformationForm
                        :must-verify-email="mustVerifyEmail"
                        :status="status"
                        class="max-w-xl"
                    />
                </div>

                <div
                    class="bg-white p-4 shadow sm:rounded-lg sm:p-8"
                >
                    <UpdatePasswordForm class="max-w-xl" />
                </div>

                <div
                    class="bg-white p-4 shadow sm:rounded-lg sm:p-8"
                >
                    <TwoFactorAuthenticationForm
                        :enabled="twoFactorEnabled"
                        :pending="twoFactorPending"
                        :qr-code="twoFactorQrCode"
                        :secret="twoFactorSecret"
                        :recovery-codes="twoFactorRecoveryCodes"
                        class="max-w-xl"
                    />
                </div>

                <div
                    class="bg-white p-4 shadow sm:rounded-lg sm:p-8"
                >
                    <DeleteUserForm class="max-w-xl" />
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
