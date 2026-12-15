<script setup lang="ts">
import PrimaryButton from "@components/button/PrimaryButton.vue";
import WaitingCommand from "@components/display/WaitingCommand.vue";
import NoteBox from "@components/feedback/NoteBox.vue";
import SetupStepBody from "@components/layout/SetupStepBody.vue";
import NumberedSteps from "@components/list/NumberedSteps.vue";
import type { AddProjectStepPageLayout, LinkCommandData } from "@generated/types/projects";

/**
 * The step that links the project's folder by a command, in the setup and in the add project dialog: it waits until
 * the command runs and then moves on by itself.
 */

// ----------[ Types ]----------

type StepLayout = NonNullable<AddProjectStepPageLayout["layout"]>;

// ----------[ Setup ]----------

defineProps<{
    layout: StepLayout;
    linkCommand: LinkCommandData;
    isLinked: boolean;
    nextHref: string;
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <div class="p-5">
        <SetupStepBody :layout="layout" :next-href="isLinked ? nextHref : null">
            <NumberedSteps :steps="linkCommand.steps" />
            <WaitingCommand
                :line="linkCommand.commandLine"
                :command="linkCommand.command"
                :copy-label="linkCommand.copyLabel"
                :copied-label="linkCommand.copiedLabel"
                :waiting-label="linkCommand.waitingLabel"
                :expires-label="linkCommand.expiresLabel"
                :expires-at="linkCommand.expiresAt"
            />
            <NoteBox>{{ linkCommand.bridgeNote }}</NoteBox>
            <template v-if="isLinked" #actions>
                <PrimaryButton :href="nextHref" data-setup-continue>{{ linkCommand.continueLabel }}</PrimaryButton>
            </template>
        </SetupStepBody>
    </div>
</template>
