<script setup lang="ts">
import SetupStepPageLayout from "@layouts/SetupStepPageLayout.vue";
import FolderStep from "../../components/setups/FolderStep.vue";
import type { FolderSetupPage } from "@generated/types/projects";

/**
 * The setup's step that chooses the project's folder, drawn by the step the add project dialog draws too.
 */

// ----------[ Setup ]----------

defineProps<
    Required<Omit<FolderSetupPage, "folderListing" | "folderMatches">> &
        Pick<FolderSetupPage, "folderListing" | "folderMatches">
>();
</script>

<template>
    <SetupStepPageLayout :header="header" :layout="layout">
        <template #step>
            <FolderStep
                :layout="layout"
                :folder="folder"
                :connect-href="connectHref"
                :command-href="commandHref"
                :connected-href="connectedHref"
                :command-step-href="commandStepHref"
            />
        </template>
    </SetupStepPageLayout>
</template>
