<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import TickedList from "@components/list/TickedList.vue";
import SetupStepPageLayout from "@layouts/SetupStepPageLayout.vue";
import GhostButton from "@components/button/GhostButton.vue";
import type { ProjectsConnectedSetupPage } from "@generated/types/projects";

/**
 * The projects connected so far, with the way to another one and Continue to the accounts step.
 */

// ----------[ Setup ]----------

const props = defineProps<Required<ProjectsConnectedSetupPage>>();
</script>

<template>
    <SetupStepPageLayout :header="header" :layout="layout" @primary="router.visit(props.nextHref)">
        <TickedList :items="projectNames.map((name) => ({ name }))" />
        <template #actions>
            <GhostButton data-setup-another @click="router.visit(props.anotherHref)">{{ anotherLabel }}</GhostButton>
        </template>
    </SetupStepPageLayout>
</template>
