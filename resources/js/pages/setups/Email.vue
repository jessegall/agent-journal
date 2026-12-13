<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import Field from "@components/form/Field.vue";
import SetupStepPageLayout from "@/layouts/SetupStepPageLayout.vue";
import type { EmailSetupPage } from "@generated/types/core";

/**
 * The second stage of the first account: the email the user signs in with.
 */

// ----------[ Setup ]----------

const props = defineProps<Required<EmailSetupPage>>();

// ----------[ State ]----------

const form = useForm({
    email: props.email,
});

// ----------[ Methods ]----------

function save(): void {
    form.post(props.saveHref);
}
</script>

<template>
    <SetupStepPageLayout :header="header" :layout="layout" is-form :is-pending="form.processing" @primary="save">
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
