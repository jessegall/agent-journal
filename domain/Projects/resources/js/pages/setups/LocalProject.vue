<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import Button from "@components/button/Button.vue";
import WaitingCommand from "@components/display/WaitingCommand.vue";
import NoteBox from "@components/feedback/NoteBox.vue";
import NumberedSteps from "@components/list/NumberedSteps.vue";
import SetupStepPageLayout from "@layouts/SetupStepPageLayout.vue";
import { visitWhen } from "@shared/visitWhen";
import type { LocalProjectSetupPage } from "@generated/types/projects";

/**
 * The command that links the project's folder, waiting until it runs and then moving on by itself.
 */
const props = defineProps<Required<LocalProjectSetupPage>>();

visitWhen(() => props.isLinked, () => props.nextHref);
</script>

<template>
    <SetupStepPageLayout :header="header" :layout="layout" @back="router.visit(props.backHref)">
        <template #header>
            <Button variant="ghost" size="sm" data-setup-skip @click="router.post(props.skipHref, { change: 'skip' })">{{ skipLabel }}</Button>
        </template>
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
    </SetupStepPageLayout>
</template>
