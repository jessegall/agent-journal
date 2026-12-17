<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import Field from "@components/form/Field.vue";
import SetupStepBody from "@components/layout/SetupStepBody.vue";
import type { AddNewProjectPage, NewProjectFormData } from "@generated/types/projects";
import { provideSetupSubmission } from "@shared/setupSubmission";

/**
 * The step that names a new project, in the setup and in the add project dialog: Create project makes it with its own
 * Git repository and goes on to the step after it.
 */

// ----------[ Types ]----------

type StepLayout = NonNullable<AddNewProjectPage["layout"]>;

// ----------[ Setup ]----------

const props = defineProps<{
    layout: StepLayout;
    form: NewProjectFormData;
    createHref: string;
    createdHref: string;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const project = useForm({
    name: "",
    next: props.createdHref,
});

// ----------[ Lifecycle ]----------

provideSetupSubmission(() => ({
    isPending: project.processing,
    pendingLabel: props.form.creatingLabel,
    isDisabled: !project.name.trim(),
}));

// ----------[ Methods ]----------

function create(): void {
    project.post(props.createHref, { preserveScroll: true });
}
</script>

<template>
    <div class="p-5">
        <SetupStepBody :layout="layout" is-form @primary="create">
            <Field
                v-model="project.name"
                :label="form.nameLabel"
                :hint="form.nameHint"
                :error="project.errors.name"
                data-new-project-name
            />
        </SetupStepBody>
    </div>
</template>
