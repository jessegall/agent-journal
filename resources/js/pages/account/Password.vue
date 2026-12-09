<script setup lang="ts">
import { router, useForm } from "@inertiajs/vue3";
import Field from "@components/form/Field.vue";
import SetupPageLayout from "@/layouts/SetupPageLayout.vue";
import { SLIDE_BACK_FLASH } from "@/layouts/setupSlide";
import { create, email } from "@/routes/account-setup";
import type { AccountPasswordPage } from "@generated/types/core";

/**
 * The account's third step: the password, with what it needs under it until a refusal says why it is too easy; Create
 * account makes the account and signs it in, the field and Back held while it runs.
 */
defineProps<AccountPasswordPage>();

const form = useForm({ password: "" });

function goBack(): void {
    router.visit(email().url, { flash: SLIDE_BACK_FLASH });
}
</script>

<template>
    <SetupPageLayout
        :header="header"
        :layout="layout"
        is-form
        :is-pending="form.processing"
        :pending-label="creatingLabel"
        @back="goBack"
        @primary="form.post(create().url)"
    >
        <Field
            v-model="form.password"
            :label="passwordLabel"
            :hint="form.errors.password ? undefined : passwordHint"
            :error="form.errors.password"
            :disabled="form.processing"
            secret
            data-account-password
        />
    </SetupPageLayout>
</template>
