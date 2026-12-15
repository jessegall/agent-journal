<script setup lang="ts">
import SetupStepPageLayout from "@layouts/SetupStepPageLayout.vue";
import GithubTokenStep from "../../components/setups/GithubTokenStep.vue";
import type { GithubTokenSetupPage } from "@generated/types/integrations";

/**
 * The personal access token form, drawn by the step the add project dialog draws too.
 */

// ----------[ Setup ]----------

defineProps<Required<GithubTokenSetupPage>>();
</script>

<template>
    <SetupStepPageLayout :header="header" :layout="layout">
        <template #step>
            <GithubTokenStep
                :layout="layout"
                :token="token"
                :connect-href="connectHref"
                :repositories-href="repositoriesHref"
            />
        </template>
    </SetupStepPageLayout>
</template>
