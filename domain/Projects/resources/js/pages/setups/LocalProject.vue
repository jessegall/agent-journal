<script setup lang="ts">
import SetupStepPageLayout from "@layouts/SetupStepPageLayout.vue";
import LocalProjectStep from "../../components/setups/LocalProjectStep.vue";
import type { LocalProjectSetupPage } from "@generated/types/projects";

/**
 * The setup's step with the command that links the project's folder, drawn by the step the add project dialog draws
 * too.
 */

// ----------[ Setup ]----------

defineProps<Required<LocalProjectSetupPage>>();
</script>

<template>
    <SetupStepPageLayout :header="header" :layout="layout">
        <template #step>
            <LocalProjectStep :layout="layout" :link-command="linkCommand" :is-linked="isLinked" :next-href="nextHref" />
        </template>
    </SetupStepPageLayout>
</template>
