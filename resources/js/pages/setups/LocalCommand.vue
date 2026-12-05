<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, watch } from "vue";
import Button from "@components/button/Button.vue";
import OneTimeCommand from "@components/display/OneTimeCommand.vue";
import InlineLoading from "@components/feedback/InlineLoading.vue";
import { choose, commandLine, folder } from "@/routes/setups";
import type { LocalCommandPage } from "@generated/types/setups";
import { useIssuedCommand } from "@shared/issuedCommand";
import SetupStep from "@components/setups/SetupStep.vue";

/**
 * The step that connects a folder of the owner's machine: the page asks for a one-time command, shows it while the
 * journal waits for the folder it reports, and confirms that folder itself once it is reported.
 */
const props = defineProps<LocalCommandPage>();

const { issued, issuing, issue } = useIssuedCommand({ revision: props.cursor.revision });
const attempt = computed(() => props.awaitedAttempt);
const isReported = computed(() => attempt.value?.status === "reported");
const isExpired = computed(
    () =>
        attempt.value !== undefined &&
        (attempt.value.status === "cancelled" || Date.parse(attempt.value.expiresAt) < Date.now()),
);
const isWaiting = computed(
    () => issued.value !== null && issued.value.attemptId === attempt.value?.id && !isExpired.value,
);

watch(isReported, confirmFolder, { immediate: true });

async function showCommand(): Promise<void> {
    issuing.revision = props.cursor.revision;
    await issue(commandLine(props.cursor.runId).url, followCommand);
}

function followCommand(): void {
    router.reload({ only: ["cursor", "awaitedAttempt"] });
}

function confirmFolder(isNowReported: boolean): void {
    if (isNowReported) router.post(folder(props.cursor.runId).url, { revision: props.cursor.revision });
}

function chooseStep(choice: string): void {
    router.post(choose({ run: props.cursor.runId, choice }).url, { revision: props.cursor.revision });
}
</script>

<template>
    <SetupStep :cursor="cursor" :title="title" :line="line">
        <template v-if="isReported">
            <InlineLoading data-setup-connecting>{{ connectingLine }}</InlineLoading>
        </template>
        <template v-else-if="isWaiting && issued !== null">
            <div class="w-full text-left" data-setup-command>
                <OneTimeCommand :key="issued.attemptId" :code-line="issued.codeLine" :expires-at="issued.expiresAt">
                    {{ instructions[1] }}
                </OneTimeCommand>
            </div>
            <p class="text-small text-text-3" data-setup-waiting>{{ waitingLine }}</p>
        </template>
        <template v-else>
            <ol class="w-full list-decimal pl-5 text-left text-small text-text-2" data-setup-instructions>
                <template v-for="instruction in instructions" :key="instruction">
                    <li>{{ instruction }}</li>
                </template>
            </ol>
            <template v-if="isExpired">
                <p class="text-small text-text-3" data-setup-expired>{{ expiredLine }}</p>
            </template>
            <Button variant="primary" :disabled="issuing.processing" data-setup-issue @click="showCommand">{{
                issueLabel
            }}</Button>
        </template>
        <Button variant="bare" data-setup-repository-choice @click="chooseStep(repositoryChoice)">{{
            repositoryLabel
        }}</Button>
        <Button variant="ghost" size="sm" data-setup-back @click="chooseStep(backChoice)">{{ backLabel }}</Button>
    </SetupStep>
</template>
