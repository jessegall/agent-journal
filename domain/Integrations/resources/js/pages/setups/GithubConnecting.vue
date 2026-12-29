<script setup lang="ts">
import SetupStepPageLayout from "@layouts/SetupStepPageLayout.vue";
import GithubConnectingStep from "../../components/setups/GithubConnectingStep.vue";
import type { GithubConnectingSetupPage } from "@generated/types/integrations";

/**
 * Waits while the chosen repository is copied, drawn by the step the add project dialog draws too.
 */

// ----------[ Setup ]----------

defineProps<GithubConnectingSetupPage>();
</script>

<template>
    <SetupStepPageLayout :header="header" :layout="layout">
        <template #step>
            <GithubConnectingStep
                :layout="layout"
                :progress="progress"
                :import-status="importStatus"
                :import-failure="importFailure"
                :import-steps="importSteps"
                :next-step="nextStep"
                :retry-step="retryStep"
            />
        </template>
    </SetupStepPageLayout>
</template>
