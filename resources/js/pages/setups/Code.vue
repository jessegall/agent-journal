<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import Field from "@components/form/Field.vue";
import SetupStepPageLayout from "@/layouts/SetupStepPageLayout.vue";
import type { CodeSetupPage } from "@generated/types/core";

/**
 * Asks for the code the installer showed, before the first account can be made.
 */

// ----------[ Setup ]----------

const props = defineProps<Required<CodeSetupPage>>();

// ----------[ State ]----------

const form = useForm({
    code: "",
});

// ----------[ Methods ]----------

function save(): void {
    form.post(props.saveHref);
}
</script>

<template>
    <SetupStepPageLayout :header="header" :layout="layout" is-form :is-pending="form.processing" @primary="save">
        <Field
            v-model="form.code"
            :label="codeLabel"
            :hint="codeHint"
            :error="form.errors.code"
            autocomplete="one-time-code"
            code
            data-setup-code
        />
    </SetupStepPageLayout>
</template>
