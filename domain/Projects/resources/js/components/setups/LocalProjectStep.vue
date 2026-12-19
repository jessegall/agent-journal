<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import PageActionButton from "@components/button/PageActionButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import WaitingCommand from "@components/display/WaitingCommand.vue";
import NoteBox from "@components/feedback/NoteBox.vue";
import NoticePanel from "@components/feedback/NoticePanel.vue";
import SetupStepBody from "@components/layout/SetupStepBody.vue";
import NumberedSteps from "@components/list/NumberedSteps.vue";
import type { AddProjectStepPageLayout, LinkCommandData } from "@generated/types/projects";

/**
 * The step that links the project's folder by a command, in the setup and in the add project dialog: it waits until
 * the command runs, then asks to confirm the folder the machine reported, and moves on by itself once it is linked.
 */

// ----------[ Types ]----------

type StepLayout = NonNullable<AddProjectStepPageLayout["layout"]>;

// ----------[ Setup ]----------

defineProps<{
    layout: StepLayout;
    linkCommand: LinkCommandData;
    nextHref: string;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Methods ]----------

function readAgain(): void {
    router.reload({ only: ["linkCommand"] });
}
</script>

<template>
    <div class="p-5">
        <SetupStepBody :layout="layout" :next-href="linkCommand.isLinked ? nextHref : null">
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
                <PrimaryButton :href="nextHref" data-setup-continue>{{ linkCommand.continueLabel }}</PrimaryButton>
            </template>
        </SetupStepBody>
    </div>
</template>
