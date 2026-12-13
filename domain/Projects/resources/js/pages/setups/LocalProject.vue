<script setup lang="ts">
import WaitingCommand from "@components/display/WaitingCommand.vue";
import NoteBox from "@components/feedback/NoteBox.vue";
import NumberedSteps from "@components/list/NumberedSteps.vue";
import SetupStepPageLayout from "@layouts/SetupStepPageLayout.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import { visitWhen } from "@shared/visitWhen";
import type { LocalProjectSetupPage } from "@generated/types/projects";

/**
 * The command that links the project's folder, waiting until it runs and then moving on by itself.
 */

// ----------[ Setup ]----------

const props = defineProps<Required<LocalProjectSetupPage>>();

// ----------[ Lifecycle ]----------

visitWhen(
    () => props.isLinked,
    () => props.nextHref,
);
</script>

<template>
    <SetupStepPageLayout :header="header" :layout="layout">
        <NumberedSteps :steps="steps" />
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
        <NoteBox>{{ bridgeNote }}</NoteBox>
        <template v-if="isLinked" #actions>
            <PrimaryButton :href="nextHref" data-setup-continue>{{ continueLabel }}</PrimaryButton>
        </template>
    </SetupStepPageLayout>
</template>
