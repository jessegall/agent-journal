<script setup lang="ts">
import PrimaryButton from "@components/button/PrimaryButton.vue";
import WaitingCommand from "@components/display/WaitingCommand.vue";
import SetupStepBody from "@components/layout/SetupStepBody.vue";
import type { GithubCommandData, GithubSetupPage } from "@generated/types/integrations";

/**
 * The command that sends the GitHub CLI's token to the journal, in the setup and in the add project dialog: it waits
 * until the command runs and then moves on by itself.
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
</script>

<template>
    <div class="p-5">
        <SetupStepBody :layout="layout" :next-href="isConnected ? nextHref : null">
            <WaitingCommand
                v-if="githubCommand.command"
                :line="githubCommand.commandLine"
                :command="githubCommand.command"
                :copy-label="githubCommand.copyLabel"
                :copied-label="githubCommand.copiedLabel"
                :waiting-label="githubCommand.waitingLabel"
                :expires-label="githubCommand.expiresLabel"
                :expires-at="githubCommand.expiresAt"
            />
            <template v-if="isConnected" #actions>
                <PrimaryButton :href="nextHref" data-setup-continue>{{ githubCommand.continueLabel }}</PrimaryButton>
            </template>
        </SetupStepBody>
    </div>
</template>
