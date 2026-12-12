<script setup lang="ts">
import { router, useForm } from "@inertiajs/vue3";
import Field from "@components/form/Field.vue";
import SetupStepPageLayout from "@/layouts/SetupStepPageLayout.vue";
import type { EmailSetupPage } from "@generated/types/core";

/**
 * The second stage of the first account: the email the user signs in with.
 */
const props = defineProps<Required<EmailSetupPage>>();
const form = useForm({ email: props.email });

function save(): void {
    form.post(props.saveHref);
}
</script>

<template>
    <SetupStepPageLayout
        :header="header"
        :layout="layout"
        is-form
        :is-pending="form.processing"
        @back="router.visit(props.backHref)"
        @primary="save"
    >
        <Field v-model="form.email" :label="emailLabel" :error="form.errors.email" email autocomplete="email" autofocus />
    </SetupStepPageLayout>
</template>
