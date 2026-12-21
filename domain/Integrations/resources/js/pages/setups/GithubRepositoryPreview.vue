<script setup lang="ts">
import SetupStepPageLayout from "@layouts/SetupStepPageLayout.vue";
import GithubRepositoryPreviewStep from "../../components/setups/GithubRepositoryPreviewStep.vue";
import type { GithubRepositoryPreviewSetupPage } from "@generated/types/integrations";

/**
 * The preview of the chosen repository, drawn by the step the add project dialog draws too.
 */

// ----------[ Setup ]----------

defineProps<Required<GithubRepositoryPreviewSetupPage>>();
</script>

<template>
    <SetupStepPageLayout :header="header" :layout="layout">
        <template #step>
            <GithubRepositoryPreviewStep
                :layout="layout"
                :preview="preview"
                :branch-picker="branchPicker"
                :confirm-href="confirmHref"
                :connecting-step="connectingStep"
            />
        </template>
    </SetupStepPageLayout>
</template>
