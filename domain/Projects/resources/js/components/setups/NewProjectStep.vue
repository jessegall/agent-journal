<script setup lang="ts">
import type { NextStepData, SetupStepLayoutData } from "@generated/types/core";
import { postToStep } from "@shared/nextStep";
import { useForm } from "@inertiajs/vue3";
import Field from "@components/form/Field.vue";
import SetupStepBody from "@components/form/SetupStepBody.vue";
import type { NewProjectFormData } from "@generated/types/projects";
import { provideSetupSubmission } from "@shared/setupSubmission";

/**
 * The step that names a new project, in the setup and in the add project dialog: Create project makes it with its own
 * Git repository and goes on to the step after it.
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

// ----------[ State ]----------

const project = useForm({
    name: "",
});

// ----------[ Lifecycle ]----------

provideSetupSubmission(() => ({
    isPending: project.processing,
    pendingLabel: props.form.creatingLabel,
    isDisabled: !project.name.trim(),
}));

// ----------[ Methods ]----------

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
    </SetupStepBody>
</template>
