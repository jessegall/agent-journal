<script setup lang="ts">
import SetupStepPageLayout from "@layouts/SetupStepPageLayout.vue";
import GithubCommandStep from "../../components/setups/GithubCommandStep.vue";
import type { GithubCommandSetupPage } from "@generated/types/integrations";

/**
 * The command that sends the GitHub CLI's token to the journal, drawn by the step the add project dialog draws too.
 */

// ----------[ Setup ]----------

defineProps<Required<GithubCommandSetupPage>>();
</script>

<template>
    <SetupStepPageLayout :header="header" :layout="layout">
        <template #step>
            <GithubCommandStep
                :layout="layout"
                :github-command="githubCommand"
                :is-connected="isConnected"
                :next-step="nextStep"
            />
        </template>
    </SetupStepPageLayout>
</template>
