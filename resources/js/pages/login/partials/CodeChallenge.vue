<script setup lang="ts">
import { router, useForm } from "@inertiajs/vue3";
import Button from "@components/button/Button.vue";
import Field from "@components/form/Field.vue";
import SetupPageLayout from "@/layouts/SetupPageLayout.vue";
import { store } from "@/routes/two-factor/login";
import type { SetupHeaderData, SetupStepLayoutData } from "@generated/types/core";

/**
 * The step of signing in that asks for a second code, the app's or a backup code's, sent under the field Fortify reads
 * for it; the switch leads to the other kind of code.
 */
const props = defineProps<{
    header: SetupHeaderData;
    layout: SetupStepLayoutData;
    codeLabel: string;
    switchLabel: string;
    refusedCode: string;
    field: "code" | "recovery_code";
    switchTo: string;
}>();

const form = useForm<Record<string, string>>({ [props.field]: "" });
</script>

<template>
    <SetupPageLayout
        :header="header"
        :layout="layout"
        is-form
        :is-pending="form.processing"
        @primary="form.post(store().url)"
    >
        <Field
            v-model="form[field]"
            :label="codeLabel"
            :error="form.errors[field] ? refusedCode : undefined"
            :disabled="form.processing"
            :code="field === 'code'"
            data-sign-in-code
        />
        <template #leading>
            <Button variant="ghost" data-sign-in-switch @click="router.visit(switchTo)">{{ switchLabel }}</Button>
        </template>
    </SetupPageLayout>
</template>
