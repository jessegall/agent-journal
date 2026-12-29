<script setup lang="ts">
import type { NextStepData, SetupStepLayoutData } from "@generated/types/core";
import { postToStep } from "@shared/nextStep";
import { useForm } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import LoadingText from "@components/feedback/LoadingText.vue";
import Field from "@components/form/Field.vue";
import FieldNote from "@components/form/FieldNote.vue";
import Select from "@components/form/Select.vue";
import SetupStepBody from "@components/form/SetupStepBody.vue";
import RepositoriesFailure from "./RepositoriesFailure.vue";
import type { BranchPickerData, RepositoryPreviewData } from "@generated/types/integrations";
import { useAskOnceListening } from "@shared/liveListening";
import { translate } from "@shared/translate";
import { useHostValues } from "@shared/useHostValues";
import { usePageError } from "@shared/usePageError";

/**
 * The preview of the chosen repository, in the setup and in the add project dialog: the branch to clone, the default one
 * until you choose another, at the commit shown with it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    layout: SetupStepLayoutData;
    preview: RepositoryPreviewData | null;
    branchPicker: BranchPickerData;
    confirmHref: string;
    connectingStep: NextStepData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const branchName = ref<string | null>(props.preview?.branch ?? null);

// ----------[ Composables ]----------

const host = useHostValues();
const importError = usePageError("repository");
const branchError = usePageError("branch");
useAskOnceListening(() => props.branchPicker.isPending, retry);

// ----------[ Computed ]----------

const options = computed(() =>
    props.branchPicker.branches.map(({ name, line }) => ({ value: name, label: name, note: line })),
);

const branch = computed(() => props.branchPicker.branches.find(({ name }) => name === branchName.value));

// ----------[ Watchers ]----------

watch(
    () => props.preview?.branch,
    (read) => (branchName.value ??= read ?? null),
);

// ----------[ Methods ]----------

function retry(): void {
    host.reload({ only: ["preview", "branchPicker"], preserveUrl: true, preserveErrors: true });
}

function confirm(): void {
    if (!props.preview || !branch.value) return;

    const { name, commit } = branch.value;
    const form = useForm<RepositoryPreviewData>({ repository: props.preview.repository, branch: name, commit });

    postToStep(form, props.confirmHref, props.connectingStep);
}
</script>

<template>
    <SetupStepBody :layout="layout" @primary="confirm">
        <template v-if="branchPicker.failure">
            <RepositoriesFailure
                :text="branchPicker.failure"
                :try-again-label="translate('core.frontend.words.try_again')"
                @retry="retry"
            />
        </template>
        <template v-else-if="branchPicker.isPending">
            <LoadingText :text="branchPicker.loadingText" />
        </template>
        <template v-else>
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
        </template>
        <template v-if="importError">
            <FieldNote tone="error" role="alert">{{ importError }}</FieldNote>
        </template>
    </SetupStepBody>
</template>
