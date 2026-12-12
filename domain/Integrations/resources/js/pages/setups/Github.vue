<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import Button from "@components/button/Button.vue";
import SetupStepPageLayout from "@layouts/SetupStepPageLayout.vue";
import type { GithubSetupPage } from "@generated/types/integrations";

/**
 * The ways to connect to GitHub: the command for the GitHub CLI, or a personal access token.
 */
const props = defineProps<Required<GithubSetupPage>>();

function choose(option: { choice: string }): void {
    if (option.choice === "command") {
        router.post(props.commandHref);

        return;
    }

    router.visit(props.tokenHref);
}
</script>

<template>
    <SetupStepPageLayout :header="header" :layout="layout" @back="router.visit(props.backHref)" @option="choose">
        <template #header>
            <Button variant="ghost" size="sm" data-setup-skip @click="router.post(props.skipHref, { change: 'skip' })">{{ skipLabel }}</Button>
        </template>
    </SetupStepPageLayout>
</template>
