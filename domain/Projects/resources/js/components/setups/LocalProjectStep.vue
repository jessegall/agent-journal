<script setup lang="ts">
import type { NextStepData, SetupStepLayoutData } from "@generated/types/core";
import { goToStep } from "@shared/nextStep";
import { useHostValues } from "@shared/useHostValues";
import PageActionButton from "@components/button/PageActionButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import WaitingCommand from "@components/display/WaitingCommand.vue";
import NoteBox from "@components/feedback/NoteBox.vue";
import NoticePanel from "@components/feedback/NoticePanel.vue";
import SetupStepBody from "@components/form/SetupStepBody.vue";
import NumberedSteps from "@components/list/NumberedSteps.vue";
import type { LinkCommandData } from "@generated/types/projects";

/**
 * The step that links the project's folder by a command, in the setup and in the add project dialog: it waits until
 * the command runs, then asks to confirm the folder the machine reported, and moves on by itself once it is linked.
 */

// ----------[ Setup ]----------

defineProps<{
    layout: SetupStepLayoutData;
    linkCommand: LinkCommandData;
    nextStep: NextStepData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Composables ]----------

const host = useHostValues();

// ----------[ Methods ]----------

function readAgain(): void {
    host.reload({ only: ["linkCommand"] });
}
</script>

<template>
    <SetupStepBody :layout="layout" :next-step="linkCommand.isLinked ? nextStep : null">
        <NumberedSteps :steps="linkCommand.steps" />
        <template v-if="linkCommand.command && linkCommand.expiresAt">
            <WaitingCommand
                :line="linkCommand.commandLine"
                :command="linkCommand.command"
                :copy-label="linkCommand.copyLabel"
                :copied-label="linkCommand.copiedLabel"
                :waiting-label="linkCommand.waitingLabel"
                :expires-label="linkCommand.expiresLabel"
                :expires-at="linkCommand.expiresAt"
                @expire="readAgain"
            />
        </template>
        <template v-else-if="linkCommand.notice">
            <NoticePanel :title="linkCommand.notice.title" :text="linkCommand.notice.text" data-link-notice>
                <template v-for="(action, index) in linkCommand.notice.actions" :key="action.label">
                    <PageActionButton :action="action" :is-primary="index === 0" />
                </template>
            </NoticePanel>
        </template>
        <template v-if="linkCommand.bridgeNote">
            <NoteBox data-bridge-note>{{ linkCommand.bridgeNote }}</NoteBox>
        </template>
        <template v-if="linkCommand.isLinked" #actions>
            <PrimaryButton data-setup-continue @click="goToStep(nextStep)">
                {{ linkCommand.continueLabel }}
            </PrimaryButton>
        </template>
    </SetupStepBody>
</template>
