<script setup lang="ts">
import WaitingCommand from "@components/display/WaitingCommand.vue";
import SetupStepPageLayout from "@layouts/SetupStepPageLayout.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import { visitWhen } from "@shared/visitWhen";
import type { GithubCommandSetupPage } from "@generated/types/integrations";

/**
 * The command that sends the GitHub CLI's token to the journal, waiting until it runs and then moving on by itself.
 */

// ----------[ Setup ]----------

const props = defineProps<Required<GithubCommandSetupPage>>();

// ----------[ Lifecycle ]----------

visitWhen(
    () => props.isConnected,
    () => props.nextHref,
);
</script>

<template>
    <SetupStepPageLayout :header="header" :layout="layout">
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
        <template v-if="isConnected" #actions>
            <PrimaryButton :href="nextHref" data-setup-continue>{{ continueLabel }}</PrimaryButton>
        </template>
    </SetupStepPageLayout>
</template>
