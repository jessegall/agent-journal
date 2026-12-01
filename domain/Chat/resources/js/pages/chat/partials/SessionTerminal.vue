<script setup lang="ts">
import AgentTerminal from "@library/AgentTerminal";
import Button from "@library/Button";
import TerminalControlBar from "@library/TerminalControlBar";
import { useTerminalController } from "@library/terminalController";
import { useTerminalResize } from "@library/terminalResize";
import { reloadChat } from "../../../chatReload";
import { ref, toRef, watch } from "vue";

/**
 * An agent's terminal in its modal: one controller for the agent, which reads only while the terminal is shown,
 * and the shared terminal drawing, with the control bar, Retry for a host that stopped reporting and Back to chat
 * when the agent's terminal does not run. Unmounting it closes its read and drops its control.
 */
const props = defineProps<{
    agentId: string;
    isShown: boolean;
    // The session and generation the opener saw, and whether it waited at a driver menu then.
    expected: { sessionId: string; generation: number } | null;
    waitsForChoice: boolean;
}>();

const sessionChanged = ref(false);

const emit = defineEmits<{
    backToChat: [];
    owner: [label: string];
    location: [label: string];
}>();

const { presentation, retry, control } = useTerminalController(
    toRef(() => props.agentId),
    toRef(() => props.isShown),
);

/**
 * Whether closing must wait for the writer: a held grant with an unfinished line shows its choices instead.
 */
function holdsCloseForDraft(): boolean {
    if (!control.hasGrant() || control.view.value.unsentLine === "") {
        return false;
    }

    void control.giveBack();

    return true;
}

defineExpose({ holdsCloseForDraft });

// An opener's notice for another session than the one the terminal shows is outdated: the agent is read again.
watch(
    () => presentation.value.screen.identity,
    (identity) => {
        const expected = props.expected;

        if (identity === null || expected === null || sessionChanged.value) {
            return;
        }
        if (identity.sessionId !== expected.sessionId || identity.processGeneration !== expected.generation) {
            sessionChanged.value = true;
            reloadChat();
        }
    },
);

watch(
    () => presentation.value.screen.identity?.containerInstance,
    (instance) => emit("location", instance ? "Contained session" : "This Mac"),
    { immediate: true },
);

const area = ref<HTMLElement | null>(null);
useTerminalResize(area, control);
</script>

<template>
    <div ref="area" class="h-full min-h-0 overflow-auto">
        <AgentTerminal :presentation="presentation">
            <template #actions="{ state }">
                <TerminalControlBar
                    :control="control"
                    :other-view-controls="presentation.screen.frame?.inputOwner === 'browser' && !control.hasGrant()"
                    :agent-id="agentId"
                    :identity="presentation.screen.identity"
                    :menu="presentation.screen.frame?.menu ?? null"
                    @owner="(label: string) => emit('owner', label)"
                />
                <template v-if="sessionChanged">
                    <p class="text-small text-warn" role="status">This session changed.</p>
                </template>
                <template v-if="waitsForChoice && state === 'live' && !sessionChanged">
                    <p class="text-small text-text-2">Waiting for your choice</p>
                </template>
                <template v-if="state === 'not_reporting' || state === 'refused' || state === 'connection_lost'">
                    <Button variant="bordered" size="sm" @click="retry">Retry</Button>
                </template>
                <template v-if="presentation.screen.frame?.hasNoTerminal || state === 'connection_lost'">
                    <Button variant="bordered" size="sm" @click="emit('backToChat')">Back to chat</Button>
                </template>
            </template>
        </AgentTerminal>
    </div>
</template>
