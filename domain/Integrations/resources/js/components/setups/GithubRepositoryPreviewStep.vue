<script setup lang="ts">
import type { NextStepData, SetupStepLayoutData } from "@generated/types/core";
import { postToStep } from "@shared/nextStep";
import { useForm } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import Field from "@components/form/Field.vue";
import FieldNote from "@components/form/FieldNote.vue";
import Select from "@components/form/Select.vue";
import SetupStepBody from "@components/form/SetupStepBody.vue";
import type { BranchPickerData, RepositoryPreviewData } from "@generated/types/integrations";
import { usePageError } from "@shared/usePageError";

/**
 * The preview of the chosen repository, in the setup and in the add project dialog: the branch to clone, the default one
 * until you choose another, at the commit shown with it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    layout: SetupStepLayoutData;
    preview: RepositoryPreviewData;
    branchPicker: BranchPickerData;
    confirmHref: string;
    connectingStep: NextStepData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const branchName = ref<string | null>(props.preview.branch);

// ----------[ Composables ]----------

const importError = usePageError("repository");
const branchError = usePageError("branch");

// ----------[ Computed ]----------

const options = computed(() =>
    props.branchPicker.branches.map(({ name, line }) => ({ value: name, label: name, note: line })),
);

const branch = computed(() => props.branchPicker.branches.find(({ name }) => name === branchName.value));

// ----------[ Methods ]----------

function confirm(): void {
    if (!branch.value) return;

    const { name, commit } = branch.value;
    const form = useForm<RepositoryPreviewData>({ repository: props.preview.repository, branch: name, commit });

    postToStep(form, props.confirmHref, props.connectingStep);
}
</script>

<template>
    <SetupStepBody :layout="layout" @primary="confirm">
        <Field v-slot="{ id, describedBy }" :label="branchPicker.label" :error="branchError">
            <Select
                :id="id"
                v-model="branchName"
                :options="options"
                :search-label="branchPicker.searchLabel"
                :invalid="branchError !== undefined"
                :aria-label="branchPicker.label"
                :aria-describedby="describedBy"
            />
        </Field>
        <template v-if="importError">
            <FieldNote tone="error" role="alert">{{ importError }}</FieldNote>
        </template>
    </SetupStepBody>
</template>
