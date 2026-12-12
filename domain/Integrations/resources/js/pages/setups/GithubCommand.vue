<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import WaitingCommand from "@components/display/WaitingCommand.vue";
import SetupStepPageLayout from "@layouts/SetupStepPageLayout.vue";
import { visitWhen } from "@shared/visitWhen";
import type { GithubCommandSetupPage } from "@generated/types/integrations";

/**
 * The command that sends the GitHub CLI's token to the journal, waiting until it runs and then moving on by itself.
 */
const props = defineProps<Required<GithubCommandSetupPage>>();

visitWhen(() => props.isConnected, () => props.nextHref);
</script>

<template>
    <SetupStepPageLayout :header="header" :layout="layout" @back="router.visit(props.backHref)">
        <WaitingCommand
            :line="commandLine"
            :command="command"
            :show-label="showLabel"
            :copy-label="copyLabel"
            :copied-label="copiedLabel"
            :waiting-label="waitingLabel"
            :expires-label="expiresLabel"
            :expires-at="expiresAt"
        />
    </SetupStepPageLayout>
</template>
