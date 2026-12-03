<script setup lang="ts">
import SettingRow from "@components/display/SettingRow.vue";
import Avatar from "./Avatar.vue";
import Button from "@components/button/Button.vue";
import Dialog from "@components/dialog/Dialog.vue";
import { keyedPost } from "@shared/keyedPost";
import { newRequestId } from "@shared/requestId";
import { switchAgent } from "@shared/sessionStarts";
import { computed, ref, watch } from "vue";
import type { AgentOptionData } from "@generated/types/chat";
import { useDriverChoice, type DriverChoice } from "../../../composables/useDriverChoice";
import DriverChoiceFields from "./DriverChoiceFields.vue";
import { driverOf } from "../../../sessionLooks";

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
const isSending = ref(false);
let requestId = newRequestId();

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
        .filter((part) => part !== null && part !== "")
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
    const choice = picker.choice.value;

    if (choice === null || !differs.value || isSending.value) {
        return;
    }

    const key = requestId;
    refusal.value = null;
    isSending.value = true;
    keyedPost(
        switchAgent.url(props.agent.id),
        { driver: choice.family, accountId: choice.accountId, model: choice.model },
        key,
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
                requestId = newRequestId();
            },
            onUncertain: () => (refusal.value = "We could not confirm the switch; open the dialog again."),
            onFinish: () => (isSending.value = false),
        },
    );
}
</script>

<template>
    <Dialog :open="true" title="Change provider or account" size="md" @close="emit('close')">
        <form class="flex w-full max-w-[500px] flex-col gap-3" data-switch-driver @submit.prevent="submit">
            <SettingRow compact width="long" title="Now" data-now>
                <div class="flex items-center gap-2 text-small text-text-2">
                <Avatar :participant="{ kind: 'agent', driver: agent.sessionDriver ?? '' }" />
                <span>{{ nowLabel }}</span>
                <span class="text-text-3">· {{ agent.status.label }}</span>
                </div>
            </SettingRow>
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
                <p class="text-text-3">The chat never changes: every message stays, and one line marks the switch.</p>
            </div>
            <template v-if="!hasSession">
                <p class="text-small text-text-3" data-no-session>{{ agent.name }} is idle.</p>
            </template>
            <template v-if="noteAfterChoice">
                <p class="text-small text-text-2" role="status">{{ noteAfterChoice }}</p>
            </template>
            <template v-if="refusal">
                <p class="text-small text-danger" role="alert">{{ refusal }}</p>
            </template>
        </form>
        <template #footer>
            <Button variant="ghost" @click="emit('close')">Cancel</Button>
            <Button
                variant="primary"
                :disabled="!differs || isSending"
                :pending="isSending"
                data-switch
                @click="submit"
                >{{ switchLabel }}</Button
            >
        </template>
    </Dialog>
</template>
