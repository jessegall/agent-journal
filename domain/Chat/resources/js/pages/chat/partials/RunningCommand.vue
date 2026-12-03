<script setup lang="ts">
import { computed } from "vue";
import type { AgentOptionData } from "@generated/types/chat";
import Dot from "@components/feedback/Dot.vue";
import { agentStateWords } from "@components/display/agentState";
import type { RunningCommandData } from "@shared/runningCommands";
import { useRunningCommand } from "../../../composables/useRunningCommand";
import { agentStateOf } from "../../../sessionLooks";

/**
 * The line above the composer: the one dot of the chat, in the agent's state, beside its words: the command it runs,
 * rolling in as each new one arrives, or else the session's own words: Idle for an idle agent, a failure's reason.
 */
const props = defineProps<{
    agent: AgentOptionData;
    inboxId: string;
    seed: RunningCommandData | null;
}>();

const { line } = useRunningCommand(
    () => props.agent.id,
    () => props.inboxId,
    () => props.seed,
);
const state = computed(() => agentStateOf(props.agent));
const stateWords = computed(() => {
    if (state.value === "idle") {
        return agentStateWords.idle;
    }

    if (state.value === "failed" && props.agent.status.reason) {
        return props.agent.status.reason;
    }

    return props.agent.status.label || agentStateWords[state.value];
});
</script>

<template>
    <p class="m-0 flex flex-none items-center gap-2 px-3.5 py-1 text-[12px] text-text-3" data-running-strip>
        <Dot :state="state" data-running-dot />
        <span
            class="pointer-events-none relative flex min-w-0 flex-[0_1_auto] items-center text-[10.5px] text-text-3"
            data-running-command
        >
            <Transition
                mode="out-in"
                enter-active-class="[transition:opacity_180ms_ease,transform_180ms_cubic-bezier(0.22,0.7,0.3,1)] motion-reduce:transition-none"
                leave-active-class="[transition:opacity_150ms_ease,transform_150ms_cubic-bezier(0.22,0.7,0.3,1)] motion-reduce:transition-none"
                enter-from-class="translate-y-[10px] opacity-0"
                leave-to-class="-translate-y-[10px] opacity-0"
            >
                <span
                    v-if="line"
                    :key="line"
                    class="inline-block max-w-full truncate font-mono opacity-75"
                    :title="line"
                    data-running-line
                    >{{ line }}</span
                >
                <span v-else key="state" class="inline-block max-w-[44ch] truncate" data-running-idle>{{
                    stateWords
                }}</span>
            </Transition>
        </span>
    </p>
</template>
