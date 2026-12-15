<script setup lang="ts">
import SetupStepPageLayout from "@layouts/SetupStepPageLayout.vue";
import ProjectsConnectedStep from "../../components/setups/ProjectsConnectedStep.vue";
import type { ProjectsConnectedSetupPage } from "@generated/types/projects";

/**
 * The projects connected so far, with the way to another one and Continue to the accounts step, drawn by the step the
 * add project dialog draws too.
 */

// ----------[ Setup ]----------

defineProps<Required<ProjectsConnectedSetupPage>>();
</script>

<template>
    <SetupStepPageLayout :header="header" :layout="layout">
        <template #step>
            <ProjectsConnectedStep
                :layout="layout"
                :project-names="projectNames"
                :another-label="anotherLabel"
                :another-href="anotherHref"
                :next-href="nextHref"
            />
        </template>
    </SetupStepPageLayout>
</template>
