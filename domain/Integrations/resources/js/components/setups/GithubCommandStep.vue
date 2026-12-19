<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import PageActionButton from "@components/button/PageActionButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import WaitingCommand from "@components/display/WaitingCommand.vue";
import NoticePanel from "@components/feedback/NoticePanel.vue";
import SetupStepBody from "@components/layout/SetupStepBody.vue";
import type { GithubCommandData, GithubSetupPage } from "@generated/types/integrations";

/**
 * The command that sends the GitHub CLI's token to the journal, in the setup and in the add project dialog: it waits
 * until the command runs and then moves on by itself, and offers a new command once it ran out.
 */

// ----------[ Types ]----------

type StepLayout = NonNullable<GithubSetupPage["layout"]>;

// ----------[ Setup ]----------

defineProps<{
    layout: StepLayout;
    githubCommand: GithubCommandData;
    isConnected: boolean;
    nextHref: string;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Methods ]----------

function readAgain(): void {
    router.reload({ only: ["githubCommand"] });
}
</script>

<template>
    <div class="p-5">
        <SetupStepBody :layout="layout" :next-href="isConnected ? nextHref : null">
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
                <PrimaryButton :href="nextHref" data-setup-continue>{{ githubCommand.continueLabel }}</PrimaryButton>
            </template>
        </SetupStepBody>
    </div>
</template>
