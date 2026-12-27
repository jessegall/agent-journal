<script setup lang="ts">
import ServiceForm from "./ServiceForm.vue";
import StepButtons from "@components/layout/StepButtons.vue";
import { useForm } from "@inertiajs/vue3";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import Field from "@components/form/Field.vue";
import FileField from "@components/form/FileField.vue";
import { useDialog } from "@shared/useDialog";
import type { ServiceSourceFormData } from "@generated/types/integrations";

/**
 * Takes what a service is read from: a spec as a text, an address or a file, or the address of an MCP server.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    sourceForm: ServiceSourceFormData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const form = useForm({
    spec: props.sourceForm.given ?? "",
    files: [] as File[],
    address: "",
});

// ----------[ Composables ]----------

const { close } = useDialog();

// ----------[ Methods ]----------

function read(): void {
    form.post(props.sourceForm.readHref, { only: ["errors"], preserveScroll: true, preserveState: true });
}
</script>

<template>
    <ServiceForm class="p-4" :line="sourceForm.line" data-service-source-form @submit="read">
        <Field
            v-model="form.spec"
            :label="sourceForm.label"
            :placeholder="sourceForm.placeholder"
            :error="form.errors.spec"
            :multiline="sourceForm.takesSpecification"
            :rows="6"
            data-service-source
            @submit="read"
        />
        <template v-if="sourceForm.takesSpecification">
            <FileField
                v-model="form.files"
                :label="sourceForm.fileLabel"
                accepted=".json,.yaml,.yml"
                :error="form.errors.files"
            />
            <Field
                v-model="form.address"
                :label="sourceForm.addressLabel"
                :hint="sourceForm.addressHint"
                :error="form.errors.address"
                @submit="read"
            />
        </template>
        <StepButtons class="ml-auto">
            <GhostButton @click="close">{{ sourceForm.cancel }}</GhostButton>
            <PrimaryButton :pending="form.processing" data-service-read @click="read">
                {{ sourceForm.submit }}
            </PrimaryButton>
        </StepButtons>
    </ServiceForm>
</template>
