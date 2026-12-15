<script setup lang="ts">
import SetupStepPageLayout from "@layouts/SetupStepPageLayout.vue";
import GithubStep from "../../components/setups/GithubStep.vue";
import type { GithubSetupPage } from "@generated/types/integrations";

/**
 * The ways to connect to GitHub, drawn by the step the add project dialog draws too.
 */

// ----------[ Setup ]----------

defineProps<Required<GithubSetupPage>>();
</script>

<template>
    <SetupStepPageLayout :header="header" :layout="layout">
        <template #step>
            <GithubStep
                :layout="layout"
                :command-href="commandHref"
                :command-step-href="commandStepHref"
                :token-href="tokenHref"
            />
        </template>
    </SetupStepPageLayout>
</template>
