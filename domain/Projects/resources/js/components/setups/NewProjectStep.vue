<script setup lang="ts">
import LoadingText from "@components/feedback/LoadingText.vue";
import { useAskOnceListening } from "@shared/liveListening";
import type { NextStepData, SetupStepLayoutData } from "@generated/types/core";
import { postToStep } from "@shared/nextStep";
import { useForm } from "@inertiajs/vue3";
import { computed, onMounted, ref, watch } from "vue";
import Field from "@components/form/Field.vue";
import FieldNote from "@components/form/FieldNote.vue";
import Select from "@components/form/Select.vue";
import SetupStepBody from "@components/form/SetupStepBody.vue";
import type { NewProjectFormData, RemoteBranchesData, RepositoryChoicesData } from "@generated/types/projects";
import { provideSetupSubmission } from "@shared/setupSubmission";
import { useDialog } from "@shared/useDialog";
import { useHostValues } from "@shared/useHostValues";
import { useDelayedWork } from "@shared/useDelayedWork";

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

const BRANCHES_DELAY = 500;

// ----------[ State ]----------

const chosen = ref<string | null>(null);
let cancelBranchesRead: (() => void) | null = null;

const project = useForm({
    name: "",
    remote: "",
    branch: "",
});

// ----------[ Composables ]----------

const readingBranches = useDelayedWork(readBranches, BRANCHES_DELAY);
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

const choices = computed(() => host.values.value.repositoryChoices as RepositoryChoicesData | undefined);
const isReadingBranches = computed(() => remote.value !== "" && remoteBranches.value === undefined);
const isBranchMissing = computed(() => remote.value !== "" && project.branch === "");

useAskOnceListening(() => choices.value?.loading != null, readChoices);

// ----------[ Watchers ]----------

watch(chosen, takeChoice);
watch(remote, readBranchesSoon);
watch(remoteBranches, (read) => (project.branch = read?.branches[0] ?? ""));

// ----------[ Lifecycle ]----------

provideSetupSubmission(() => ({
    isPending: project.processing,
    pendingLabel: props.form.creatingLabel,
    isDisabled: !project.name.trim() || isBranchMissing.value,
}));

onMounted(readChoices);

// ----------[ Methods ]----------

function readChoices(): void {
    host.reload({ only: ["repositoryChoices"], preserveUrl: true, preserveErrors: true });
}

function takeChoice(address: string | null): void {
    const choice = choices.value?.choices.find((offered) => offered.value === address);

    if (choice === undefined) return;

    project.remote = choice.value;
    project.name ||= choice.label.split("/").at(-1) ?? "";
}

function readBranchesSoon(typed: string): void {
    readingBranches.drop();
    cancelBranchesRead?.();

    if (typed === "") return;

    readingBranches.askFor(typed);
}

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
    postToStep(project, props.createHref, props.createdStep, { onSuccess: () => useDialog().close() });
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
        <template v-if="choices?.loading"><LoadingText :text="choices.loading" /></template>
        <template v-if="choices?.choices.length">
            <Field v-slot="{ id, describedBy }" :label="form.choiceLabel" data-repository-choice>
                <Select
                    :id="id"
                    v-model="chosen"
                    :options="choices.choices"
                    :search-label="form.choiceSearchLabel"
                    :aria-label="form.choiceLabel"
                    :aria-describedby="describedBy"
                />
            </Field>
        </template>
        <template v-if="choices?.failure">
            <FieldNote tone="error" role="alert">{{ choices.failure }}</FieldNote>
        </template>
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
