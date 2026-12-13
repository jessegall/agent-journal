<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import Field from "@components/form/Field.vue";
import SetupStepPageLayout from "@/layouts/SetupStepPageLayout.vue";
import type { PasswordSetupPage } from "@generated/types/core";

/**
 * The third stage of the first account: the password, which creates the account.
 */

// ----------[ Setup ]----------

const props = defineProps<Required<PasswordSetupPage>>();

// ----------[ State ]----------

const form = useForm({
    password: "",
});

// ----------[ Methods ]----------

function create(): void {
    form.post(props.createHref, { onError: () => form.reset("password") });
}
</script>

<template>
    <SetupStepPageLayout
        :header="header"
        :layout="layout"
        is-form
        :is-pending="form.processing"
        :pending-label="creatingLabel"
        @primary="create"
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
