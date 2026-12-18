<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import Field from "@components/form/Field.vue";
import SetupStepPageLayout from "@/layouts/SetupStepPageLayout.vue";
import type { NameSetupPage } from "@generated/types/core";

/**
 * The first stage of the first account: the first and last name side by side, kept for the next steps.
 */

// ----------[ Setup ]----------

const props = defineProps<Required<NameSetupPage>>();

// ----------[ State ]----------

const form = useForm({
    first_name: props.firstName ?? undefined,
    last_name: props.lastName ?? undefined,
});

// ----------[ Methods ]----------

function save(): void {
    form.post(props.saveHref);
}
</script>

<template>
    <SetupStepPageLayout :header="header" :layout="layout" is-form :is-pending="form.processing" @primary="save">
        <div class="grid grid-cols-2 gap-3" data-setup-name>
            <Field
                v-model="form.first_name"
                :label="firstNameLabel"
                :error="form.errors.first_name"
                autocomplete="given-name"
            />
            <Field
                v-model="form.last_name"
                :label="lastNameLabel"
                :error="form.errors.last_name"
                autocomplete="family-name"
            />
        </div>
    </SetupStepPageLayout>
</template>
