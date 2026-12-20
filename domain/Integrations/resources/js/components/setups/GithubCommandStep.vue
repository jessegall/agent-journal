<script setup lang="ts">
import type { NextStepData, SetupStepLayoutData } from "@generated/types/core";
import { goToStep } from "@shared/nextStep";
import { useHostValues } from "@shared/useHostValues";
import PageActionButton from "@components/button/PageActionButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import WaitingCommand from "@components/display/WaitingCommand.vue";
import NoticePanel from "@components/feedback/NoticePanel.vue";
import SetupStepBody from "@components/form/SetupStepBody.vue";
import type { GithubCommandData } from "@generated/types/integrations";

/**
 * The command that sends the GitHub CLI's token to the journal, in the setup and in the add project dialog: it waits
 * until the command runs and then moves on by itself, and offers a new command once it ran out.
 */

// ----------[ Setup ]----------

defineProps<{
    layout: SetupStepLayoutData;
    githubCommand: GithubCommandData;
    isConnected: boolean;
    nextStep: NextStepData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Composables ]----------

const host = useHostValues();

// ----------[ Methods ]----------

function readAgain(): void {
    host.reload({ only: ["githubCommand"] });
}
</script>

<template>
    <SetupStepBody :layout="layout" :next-step="isConnected ? nextStep : null">
        <template v-if="githubCommand.command">
            <WaitingCommand
                :line="githubCommand.commandLine"
                :command="githubCommand.command"
                :copy-label="githubCommand.copyLabel"
                :copied-label="githubCommand.copiedLabel"
                :waiting-label="githubCommand.waitingLabel"
                :expires-label="githubCommand.expiresLabel"
                :expires-at="githubCommand.expiresAt"
                @expire="readAgain"
            />
        </template>
        <template v-else-if="!isConnected">
            <NoticePanel :title="githubCommand.endedTitle" :text="githubCommand.endedText" data-command-ended>
                <PageActionButton :action="githubCommand.renewal" is-primary />
            </NoticePanel>
        </template>
        <template v-if="isConnected" #actions>
            <PrimaryButton data-setup-continue @click="goToStep(nextStep)">
                {{ githubCommand.continueLabel }}
            </PrimaryButton>
        </template>
    </SetupStepBody>
</template>
