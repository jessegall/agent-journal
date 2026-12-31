<script setup lang="ts">
import SetupStepPageLayout from "@layouts/SetupStepPageLayout.vue";
import GithubRepositoriesStep from "../../components/setups/GithubRepositoriesStep.vue";
import type { GithubRepositoriesSetupPage } from "@generated/types/integrations";

/**
 * The repository picker, drawn by the step the add project dialog draws too.
 */

// ----------[ Setup ]----------

defineProps<GithubRepositoriesSetupPage>();
</script>

<template>
    <SetupStepPageLayout :header="header" :layout="layout">
        <template #step>
            <GithubRepositoriesStep
                :layout="layout"
                :picker="picker"
                :picking="picking"
                :check="check"
                :listing="listing"
            />
        </template>
    </SetupStepPageLayout>
</template>
