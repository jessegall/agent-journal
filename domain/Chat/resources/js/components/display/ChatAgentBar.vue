<script setup lang="ts">
import ChatStopButton from "../button/ChatStopButton.vue";
import { computed, watch } from "vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import type { ChatAgentActivityData, ChatAgentBarData } from "@generated/types/chat";
import ChatAgentMenu from "./ChatAgentMenu.vue";
import { useActivityQueue } from "../../composables/useActivityQueue";

/**
 * The bar under a chat's composer: on the left that the agent works, with each tool and command it runs rolling up into place, that
 * it thinks after a quiet while, what it waits for, or that it is idle or offline; on the right the agent and its menu.
 */
const props = withDefaults(defineProps<{ bar: ChatAgentBarData; activity?: ChatAgentActivityData[] }>(), {
    activity: () => [],
});
const emit = defineEmits<{ activity: []; terminal: [] }>();

const queue = useActivityQueue();
const turnLabel = computed(() => (queue.isThinking.value ? props.bar.thinkingLabel : props.bar.workingLabel));
const command = computed(() => (queue.isThinking.value ? null : queue.shown.value));
const queuedKeys = new Set<string>();

/** Queues the activities of this chat's agent it has not queued before: a list is delivered again with each new one. */
function queueNew(activities: ChatAgentActivityData[]): void {
    for (const activity of activities) {
        const isNew = activity.actorId === props.bar.agent?.actorId && !queuedKeys.has(activity.key);

        if (isNew) {
            queuedKeys.add(activity.key);
            queue.push({ key: activity.key, program: activity.program, arguments: activity.arguments ?? "" });
        }
    }
}

// A page opened in the middle of a turn shows the turn's latest activity at once, never the ones before it.
props.activity.slice(0, -1).forEach((activity) => queuedKeys.add(activity.key));
queueNew(props.activity);

watch(() => props.activity, queueNew, { deep: true });

watch(
    () => props.bar.isWorking,
    (isWorking) => (isWorking ? queue.start() : queue.clear()),
    { immediate: true },
);
</script>

<template>
    <div class="flex min-w-0 items-center justify-between gap-3 px-1" data-chat-agent-bar>
        <span class="flex min-w-0 items-center gap-2">
            <span class="relative flex min-w-0 items-center overflow-hidden font-mono" data-running-command>
                <template v-if="bar.isWorking">
                    <span class="flex min-w-0 items-center gap-2">
                        <StateBadge :label="turnLabel" tone="busy" data-chat-turn />
                        <Transition name="roll" mode="out-in">
                            <span
                                v-if="command !== null"
                                :key="command.key"
                                class="min-w-0 truncate text-[10.5px] text-text-3"
                                data-chat-activity-line
                            >
                                <span class="font-semibold text-text-2" data-chat-activity-program>{{
                                    command.program
                                }}</span>
                                <span class="ml-1.5 text-text-4" data-chat-activity-arguments>{{
                                    command.arguments
                                }}</span>
                            </span>
                        </Transition>
                    </span>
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
                    <StateBadge :label="bar.restingLabel" tone="quiet" />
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
