<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, onMounted, watch } from "vue";
import Button from "@components/button/Button.vue";
import OneTimeCommand from "@components/display/OneTimeCommand.vue";
import InlineLoading from "@components/feedback/InlineLoading.vue";
import NumberedSteps from "@components/list/NumberedSteps.vue";
import SetupStepPageLayout from "@/layouts/SetupStepPageLayout.vue";
import { commandLine, folder } from "@/routes/setups";
import type { LocalCommandPage } from "@generated/types/setups";
import { useIssuedCommand } from "@shared/issuedCommand";
import StepNote from "./partials/StepNote.vue";

/**
 * The step that connects a folder of the owner's machine: the page shows a one-time command at once, waits for the
 * folder it reports, and confirms that folder itself once it is reported. An expired command is replaced on request.
 * On a journal of the owner's machine it is the Choose a folder step, with the server's note on the system bridge.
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
onMounted(showFirstCommand);

function showFirstCommand(): void {
    if (!isReported.value) void showCommand();
}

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
</script>

<template>
    <SetupStepPageLayout :cursor="cursor" :layout="layout">
        <template v-if="instructions.length > 0">
            <NumberedSteps :steps="instructions" data-setup-instructions />
        </template>
        <template v-if="isReported">
            <InlineLoading data-setup-connecting>{{ connectingLine }}</InlineLoading>
        </template>
        <template v-else-if="isWaiting && issued !== null">
            <OneTimeCommand
                :key="issued.attemptId"
                :code-line="issued.codeLine"
                :expires-at="issued.expiresAt"
                data-setup-command
            >
                {{ commandLabel }}
            </OneTimeCommand>
        </template>
        <template v-else-if="isExpired">
            <p class="m-0 text-small text-text-3" data-setup-expired>{{ expiredLine }}</p>
            <div>
                <Button variant="bordered" :disabled="issuing.processing" data-setup-issue @click="showCommand">{{
                    issueLabel
                }}</Button>
            </div>
        </template>
        <template v-for="note in notes" :key="note">
            <StepNote data-setup-note>{{ note }}</StepNote>
        </template>
    </SetupStepPageLayout>
</template>
