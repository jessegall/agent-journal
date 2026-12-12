<script setup lang="ts">
import ChatStopButton from "../button/ChatStopButton.vue";
import { computed, watch } from "vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import type { ChatAgentActivityData, ChatAgentBarData } from "@generated/types/chat";
import ChatAgentMenu from "./ChatAgentMenu.vue";
import { useActivityQueue } from "../../composables/useActivityQueue";

/**
 * The bar under a chat's composer: on the left what the agent is doing now, each command it starts rolling up into
 * place, thinking after a quiet while, or idle; on the right the agent and its menu.
 */
const props = withDefaults(defineProps<{ bar: ChatAgentBarData; activity?: ChatAgentActivityData[] }>(), {
    activity: () => [],
});
const emit = defineEmits<{ activity: []; terminal: [] }>();

const queue = useActivityQueue();
const tone = computed(() => (props.bar.isWorking ? "busy" : "quiet"));
// A started command means the agent works, even before the bar's own reload says so.
const isRolling = computed(() => queue.shown.value !== null || (queue.isThinking.value && props.bar.isWorking));
const lineKey = computed(() => (queue.isThinking.value ? "thinking" : (queue.shown.value?.key ?? "none")));

// The commands already queued or seen when the page loaded, so a list delivered again adds only what is new.
const queuedKeys = new Set<string>(props.activity.map((activity) => activity.key));

watch(
    () => props.activity,
    (activities) => {
        for (const activity of activities) {
            const isNew = activity.actorId === props.bar.agent?.actorId && !queuedKeys.has(activity.key);

            if (isNew) {
                queuedKeys.add(activity.key);
                queue.push({ key: activity.key, program: activity.program, arguments: activity.arguments ?? "" });
            }
        }
    },
    { deep: true },
);

watch(
    () => props.bar.isWorking,
    (isWorking) => {
        if (!isWorking) {
            queue.clear();
        }
    },
);
</script>

<template>
    <div class="flex min-w-0 items-center justify-between gap-3 px-1" data-chat-agent-bar>
        <span class="flex min-w-0 items-center gap-2">
            <span class="relative flex min-w-0 items-center overflow-hidden font-mono" data-running-command>
                <template v-if="isRolling">
                    <Transition name="roll" mode="out-in">
                        <span :key="lineKey" class="min-w-0 truncate text-small text-text-2" data-chat-activity-line>
                            <template v-if="queue.isThinking.value">{{ bar.thinkingLabel }}</template>
                            <template v-else>
                                <span data-chat-activity-program>{{ queue.shown.value?.program }}</span>
                                <span class="ml-1.5 text-[10.5px] text-text-3" data-chat-activity-arguments>
                                    {{ queue.shown.value?.arguments }}</span
                                >
                            </template>
                        </span>
                    </Transition>
                </template>
                <template v-else-if="bar.waitingFor !== null">
                    <span class="flex min-w-0 items-center" data-chat-waiting>
                        <StateBadge :label="bar.waitingLabel" tone="busy" />
                        <span class="ml-1.5 truncate text-[10.5px] text-text-3" data-chat-waiting-for>{{
                            bar.waitingFor
                        }}</span>
                    </span>
                </template>
                <template v-else>
                    <StateBadge :label="bar.active" :tone="tone" />
                </template>
            </span>
            <template v-if="bar.stop !== null">
                <ChatStopButton :stop="bar.stop" />
            </template>
        </span>
        <template v-if="bar.agent">
            <ChatAgentMenu :agent="bar.agent" :bar="bar" @activity="emit('activity')" @terminal="emit('terminal')" />
        </template>
    </div>
</template>

<style scoped>
/* A new command rolls up into place: the old one leaves upward, then the new one rises from below. */
.roll-enter-active {
    transition:
        opacity 180ms ease,
        transform 180ms cubic-bezier(0.22, 0.7, 0.3, 1);
}

.roll-leave-active {
    transition:
        opacity 150ms ease,
        transform 150ms cubic-bezier(0.22, 0.7, 0.3, 1);
}

.roll-enter-from {
    opacity: 0;
    transform: translateY(10px);
}

.roll-leave-to {
    opacity: 0;
    transform: translateY(-10px);
}
</style>
