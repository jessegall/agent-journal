<script setup lang="ts">
import { computed, watch } from "vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import type { ChatAgentActivityData, ChatAgentBarData, ChatConversationData } from "@generated/types/chat";
import ChatAgentMenu from "./ChatAgentMenu.vue";
import { useActivityQueue } from "../../composables/useActivityQueue";

/**
 * The line under a chat's composer, in one quiet colour: on the left what the agent does in a word, and after it, always at
 * the same place, the command it runs, each rolling up into place, or what it waits for; on the right the agent and its
 * menu. Nothing in it but the menu takes a click.
 */
const props = withDefaults(
    defineProps<{
        bar: ChatAgentBarData;
        panels: ChatConversationData["panels"];
        activity?: ChatAgentActivityData[];
    }>(),
    {
        activity: () => [],
    },
);
const emit = defineEmits<{ panel: [key: string] }>();

const queue = useActivityQueue();
const isStopping = computed(() => props.bar.isWorking && props.bar.stop?.isRequested === true);
const waitingFor = computed(() => (props.bar.isWorking ? null : props.bar.waitingFor));
const isOffline = computed(() => !props.bar.isWorking && waitingFor.value === null && props.bar.isOffline);
const state = computed(() => {
    if (isStopping.value) return props.bar.stoppingLabel;
    if (props.bar.isWorking) return queue.isThinking.value ? props.bar.thinkingLabel : props.bar.workingLabel;

    return waitingFor.value === null ? props.bar.restingLabel : props.bar.waitingLabel;
});
const isCommandShown = computed(() => props.bar.isWorking && !isStopping.value && !queue.isThinking.value);
const command = computed(() => (isCommandShown.value ? queue.shown.value : null));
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
    <div class="flex h-6 min-w-0 items-center justify-between gap-3 px-1" data-chat-agent-bar>
        <div class="flex min-w-0 flex-1 items-baseline gap-2.5 overflow-hidden" data-running-command>
            <StateBadge
                role="status"
                class="w-16 flex-none"
                :label="state"
                :tone="isOffline ? 'waiting' : 'quiet'"
                :pulses="bar.isWorking"
                data-chat-state
            />
            <Transition name="roll" mode="out-in">
                <span
                    v-if="command !== null"
                    :key="command.key"
                    class="min-w-0 truncate font-mono text-[10px] font-semibold text-text-4/80"
                    data-chat-activity-line
                >
                    <span data-chat-activity-program>{{ command.program }}</span>
                    <span class="ml-1.5 font-normal text-text-4/60" data-chat-activity-arguments>
                        {{ command.arguments }}
                    </span>
                </span>
                <span
                    v-else-if="waitingFor !== null"
                    class="min-w-0 truncate text-small text-text-4"
                    data-chat-waiting-for
                >
                    {{ waitingFor }}
                </span>
            </Transition>
        </div>
        <template v-if="bar.agent">
            <ChatAgentMenu :agent="bar.agent" :bar="bar" :panels="panels" @panel="(key) => emit('panel', key)" />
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
