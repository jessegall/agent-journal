<script setup lang="ts">
import SetupStepPageLayout from "@layouts/SetupStepPageLayout.vue";
import NewProjectStep from "../../components/setups/NewProjectStep.vue";
import type { NewProjectSetupPage } from "@generated/types/projects";

/**
 * The setup's step that names a new project, drawn by the step the add project dialog draws too.
 */

// ----------[ Setup ]----------

defineProps<Required<NewProjectSetupPage>>();
</script>

<template>
    <SetupStepPageLayout :header="header" :layout="layout">
        <template #step>
            <NewProjectStep :layout="layout" :form="form" :create-href="createHref" :created-href="createdHref" />
        </template>
    </SetupStepPageLayout>
</template>
