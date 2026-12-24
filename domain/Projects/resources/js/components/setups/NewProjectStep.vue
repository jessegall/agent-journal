<script setup lang="ts">
import type { NextStepData, SetupStepLayoutData } from "@generated/types/core";
import { postToStep } from "@shared/nextStep";
import { useForm } from "@inertiajs/vue3";
import { computed, watch } from "vue";
import Field from "@components/form/Field.vue";
import FieldNote from "@components/form/FieldNote.vue";
import Select from "@components/form/Select.vue";
import SetupStepBody from "@components/form/SetupStepBody.vue";
import type { NewProjectFormData, RemoteBranchesData } from "@generated/types/projects";
import { provideSetupSubmission } from "@shared/setupSubmission";
import { useHostValues } from "@shared/useHostValues";

/**
 * The step that names a new project, in the setup and in the add project dialog: Create project makes it with its own
 * Git repository, or a clone of the repository typed on the branch chosen, and goes on to the step after it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    layout: SetupStepLayoutData;
    form: NewProjectFormData;
    createHref: string;
    createdStep: NextStepData;
}>();

defineOptions({
    inheritAttrs: false,
});

/**
 * The milliseconds the remote stays the same before its branches are read.
 */
const BRANCHES_DELAY = 500;

// ----------[ State ]----------

const project = useForm({
    name: "",
    remote: "",
    branch: "",
});

let branchesTimer: ReturnType<typeof setTimeout> | undefined;
let cancelBranchesRead: (() => void) | null = null;

// ----------[ Composables ]----------

const host = useHostValues();

// ----------[ Computed ]----------

const remote = computed(() => project.remote.trim());

const remoteBranches = computed(() => {
    const read = host.values.value.remoteBranches as RemoteBranchesData | undefined;

    return read?.remote === remote.value ? read : undefined;
});

const branchOptions = computed(() =>
    (remoteBranches.value?.branches ?? []).map((name) => ({ value: name, label: name })),
);

const isReadingBranches = computed(() => remote.value !== "" && remoteBranches.value === undefined);

const isBranchMissing = computed(() => remote.value !== "" && project.branch === "");

// ----------[ Lifecycle ]----------

provideSetupSubmission(() => ({
    isPending: project.processing,
    pendingLabel: props.form.creatingLabel,
    isDisabled: !project.name.trim() || isBranchMissing.value,
}));

watch(remote, readBranchesSoon);

watch(remoteBranches, (read) => (project.branch = read?.branches[0] ?? ""));

// ----------[ Methods ]----------

/**
 * Reads the branches of the remote once it stayed the same a moment, and drops a read of the remote before it.
 */
function readBranchesSoon(typed: string): void {
    clearTimeout(branchesTimer);
    cancelBranchesRead?.();

    if (typed === "") return;

    branchesTimer = setTimeout(() => readBranches(typed), BRANCHES_DELAY);
}

/**
 * Reads the branches of the remote, its default branch first.
 */
function readBranches(typed: string): void {
    host.reload({
        only: ["remoteBranches"],
        data: { remote: typed },
        preserveUrl: true,
        preserveErrors: true,
        onCancelToken: (token) => (cancelBranchesRead = token.cancel),
    });
}

function create(): void {
    postToStep(project, props.createHref, props.createdStep);
}
</script>

<template>
    <SetupStepBody :layout="layout" is-form @primary="create">
        <Field
            v-model="project.name"
            :label="form.nameLabel"
            :hint="form.nameHint"
            :error="project.errors.name"
            data-new-project-name
        />
        <Field
            v-model="project.remote"
            :label="form.remoteLabel"
            :hint="form.remoteHint"
            :error="project.errors.remote"
            data-new-project-remote
        />
        <template v-if="remote !== ''">
            <Field v-slot="{ id, describedBy }" :label="form.branchLabel" :error="project.errors.branch">
                <Select
                    :id="id"
                    v-model="project.branch"
                    :options="branchOptions"
                    :placeholder="isReadingBranches ? form.readingBranchesLabel : undefined"
                    :disabled="isReadingBranches"
                    :search-label="form.branchSearchLabel"
                    :invalid="project.errors.branch !== undefined"
                    :aria-label="form.branchLabel"
                    :aria-describedby="describedBy"
                />
            </Field>
            <template v-if="remoteBranches?.failure">
                <FieldNote tone="error" role="alert">{{ remoteBranches.failure }}</FieldNote>
            </template>
        </template>
    </SetupStepBody>
</template>
