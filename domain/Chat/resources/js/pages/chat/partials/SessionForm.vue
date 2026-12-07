<script setup lang="ts">
import SettingItem from "@components/display/SettingItem.vue";
import Avatar from "./Avatar.vue";
import Button from "@components/button/Button.vue";
import Dialog from "@components/dialog/Dialog.vue";
import { useKeyedForm } from "@shared/keyedPost";
import { newRequestId } from "@shared/requestId";
import { nextStart } from "@generated/routes/agents";
import { switchAgent } from "@shared/sessionStarts";
import { computed, ref, watch } from "vue";
import type { AgentOptionData } from "@generated/types/chat";
import { useDriverChoice, type DriverChoice } from "../../../composables/useDriverChoice";
import DriverChoiceFields from "./DriverChoiceFields.vue";
import { driverOf } from "../../../sessionStyles";

/**
 * The Switch driver dialog, so the user moves an agent to another driver, account or model: another model keeps the
 * session and its conversation, another account or driver starts a new session. Without a session it keeps the choice
 * for the next start.
 */
const props = defineProps<{ agent: AgentOptionData }>();

const emit = defineEmits<{ close: [] }>();

const currentFamily = driverOf(props.agent);
const picker = useDriverChoice(() => ({ family: currentFamily ?? undefined, model: props.agent.sessionModel ?? undefined }));
const noteAfterChoice = ref<string | null>(null);
const refusal = ref<string | null>(null);
const { form: switchForm, send, retry, uncertain, checkingReceipt } = useKeyedForm();

// The choice as the dialog first showed it, so Switch stays off until something differs from it.
const shownFirst = ref<DriverChoice | null>(null);
watch(
    () => picker.choice.value,
    (choice) => {
        if (shownFirst.value === null && choice !== null && choice.family === currentFamily) {
            shownFirst.value = { ...choice };
        }
    },
    { immediate: true },
);

const hasSession = computed(() => props.agent.sessionId !== null);
const isSameDriver = computed(() => picker.family.value === currentFamily);
// Only another model keeps the session: another account or driver needs a session of its own.
const keepsSession = computed(
    () => isSameDriver.value && shownFirst.value !== null && picker.accountId.value === shownFirst.value.accountId,
);
const nowLabel = computed(() =>
    [props.agent.sessionDriverLabel ?? currentFamily ?? "No driver yet", props.agent.sessionModel]
        .filter((detail) => detail !== null && detail !== "")
        .join(" · "),
);
const differs = computed(() => {
    const choice = picker.choice.value;
    const first = shownFirst.value;

    return (
        choice !== null &&
        (first === null ||
            choice.family !== first.family ||
            choice.model !== first.model ||
            choice.accountId !== first.accountId)
    );
});
const switchLabel = computed(() => (isSameDriver.value ? "Switch" : `Switch to ${picker.driverLabel.value}`));

function submit(): void {
    if (uncertain.value !== undefined) {
        void retry();
        return;
    }

    const choice = picker.choice.value;

    if (choice === null || !differs.value || switchForm.processing) {
        return;
    }

    refusal.value = null;
    send(
        switchAgent.url(props.agent.id),
        { driver: choice.family, accountId: choice.accountId, model: choice.model },
        newRequestId(),
        {
            onAccepted: () => {
                if (hasSession.value) {
                    emit("close");

                    return;
                }

                noteAfterChoice.value = `You changed ${props.agent.name} to ${picker.driverLabel.value}`;
            },
            onRefused: (reason) => {
                refusal.value = reason;
            },
            onUncertain: () => (refusal.value = "The journal did not confirm the switch."),
        },
    );
}

function saveNextStart(): void {
    const choice = picker.choice.value;

    if (choice === null || switchForm.processing) {
        return;
    }

    refusal.value = null;
    send(
        nextStart.url(props.agent.id),
        {
            driver: choice.family,
            accountId: choice.accountId,
            accountRevision: choice.accountRevision,
            model: choice.model,
        },
        newRequestId(),
        {
            onAccepted: () => (noteAfterChoice.value = "Saved for the next start"),
            onRefused: (reason) => (refusal.value = reason),
            onUncertain: () => (refusal.value = "The next-start choice could not be confirmed."),
        },
    );
}

</script>

<template>
    <Dialog :open="true" title="Change provider or account" size="md" @close="emit('close')">
        <form class="flex w-full max-w-[500px] flex-col gap-3" data-switch-driver @submit.prevent="submit">
            <SettingItem compact width="long" title="Now" data-now>
                <div class="flex items-center gap-2 text-small text-text-2">
                <Avatar :participant="{ kind: 'agent', driver: agent.sessionDriver ?? '' }" />
                <span>{{ nowLabel }}</span>
                <span class="text-text-3">· {{ agent.status.label }}</span>
                </div>
            </SettingItem>
            <DriverChoiceFields :picker="picker" />
            <div
                class="flex flex-col gap-1.5 rounded-field border border-line p-3 text-small text-text-2"
                data-conversation
            >
                <b class="text-text">The conversation</b>
                <template v-if="keepsSession">
                    <p data-same-driver>
                        {{ agent.name }} keeps its session and conversation; its next turn runs on the new model.
                    </p>
                </template>
                <template v-else>
                    <p>A new session starts on {{ picker.driverLabel.value }}, and the chat stays here to read.</p>
                </template>
            </div>
            <template v-if="!hasSession">
                <p class="text-small text-text-3" data-no-session>{{ agent.name }} is idle.</p>
            </template>
            <template v-if="noteAfterChoice">
                <p class="text-small text-text-2" role="status">{{ noteAfterChoice }}</p>
            </template>
            <template v-if="switchForm.errors.command || refusal">
                <p class="text-small text-danger" role="alert">{{ switchForm.errors.command ?? refusal }}</p>
            </template>
        </form>
        <template #footer>
            <Button variant="ghost" @click="emit('close')">Cancel</Button>
            <Button variant="bordered" :disabled="!differs || switchForm.processing" @click="saveNextStart">
                Use on next start
            </Button>
            <Button
                variant="primary"
                :disabled="(!differs && !uncertain) || switchForm.processing"
                :pending="switchForm.processing || checkingReceipt"
                data-switch
                @click="submit"
                >{{ uncertain ? "Check switch" : switchLabel }}</Button
            >
        </template>
    </Dialog>
</template>
