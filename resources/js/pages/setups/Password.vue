<script setup lang="ts">
import Field from "@components/form/Field.vue";
import { useSingleFieldForm } from "@/composables/useSingleFieldForm";
import SetupStepPageLayout from "@/layouts/SetupStepPageLayout.vue";
import type { PasswordSetupPage } from "@generated/types/core";

/**
 * The third stage of the first account: the password, which creates the account.
 */

// ----------[ Setup ]----------

const props = defineProps<Required<PasswordSetupPage>>();

// ----------[ Composables ]----------

const { form, send } = useSingleFieldForm("password", "", props.createHref, true);
</script>

<template>
    <SetupStepPageLayout
        :header="header"
        :layout="layout"
        is-form
        :is-pending="form.processing"
        :pending-label="creatingLabel"
        @primary="send"
    >
        <Field
            v-model="form.password"
            :label="passwordLabel"
            :hint="passwordHint"
            :error="form.errors.password"
            secret
            autocomplete="new-password"
            autofocus
        />
    </SetupStepPageLayout>
</template>
