<script setup lang="ts">
import { router, useForm } from "@inertiajs/vue3";
import Field from "@components/form/Field.vue";
import SetupPageLayout from "@/layouts/SetupPageLayout.vue";
import { SLIDE_BACK_FLASH } from "@/layouts/setupSlide";
import { name } from "@/routes/account-setup";
import { save } from "@/routes/account-setup/email";
import type { AccountEmailPage } from "@generated/types/core";

/**
 * The account's second step: the email it signs in with; Continue keeps it and asks for the password.
 */
const props = defineProps<AccountEmailPage>();

const form = useForm({ email: props.email });

function goBack(): void {
    router.visit(name().url, { flash: SLIDE_BACK_FLASH });
}
</script>

<template>
    <SetupPageLayout
        :header="header"
        :layout="layout"
        is-form
        :is-pending="form.processing"
        @back="goBack"
        @primary="form.post(save().url)"
    >
        <Field
            v-model="form.email"
            :label="emailLabel"
            :error="form.errors.email"
            email
            autocomplete="email"
            data-account-email
        />
    </SetupPageLayout>
</template>
