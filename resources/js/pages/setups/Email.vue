<script setup lang="ts">
import Field from "@components/form/Field.vue";
import { useSingleFieldForm } from "@/composables/useSingleFieldForm";
import SetupStepPageLayout from "@/layouts/SetupStepPageLayout.vue";
import type { EmailSetupPage } from "@generated/types/core";

/**
 * The second stage of the first account: the email the user signs in with.
 */

// ----------[ Setup ]----------

const props = defineProps<Required<EmailSetupPage>>();

// ----------[ Composables ]----------

const { form, send } = useSingleFieldForm("email", props.email, props.saveHref, false);
</script>

<template>
    <SetupStepPageLayout :header="header" :layout="layout" is-form :is-pending="form.processing" @primary="send">
        <Field
            v-model="form.email"
            :label="emailLabel"
            :error="form.errors.email"
            email
            autocomplete="email"
            autofocus
        />
    </SetupStepPageLayout>
</template>
