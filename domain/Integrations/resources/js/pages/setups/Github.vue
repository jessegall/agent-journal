<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import SetupStepPageLayout from "@layouts/SetupStepPageLayout.vue";
import type { GithubSetupPage } from "@generated/types/integrations";

/**
 * The ways to connect to GitHub: the command for the GitHub CLI, or a personal access token.
 */

// ----------[ Setup ]----------

const props = defineProps<Required<GithubSetupPage>>();

// ----------[ Methods ]----------

function choose(option: { choice: string }): void {
    if (option.choice === "command") {
        router.post(props.commandHref);

        return;
    }

    router.visit(props.tokenHref);
}
</script>

<template>
    <SetupStepPageLayout :header="header" :layout="layout" @option="choose"></SetupStepPageLayout>
</template>
