<script setup lang="ts">
import { computed, watch } from "vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import type { ChatAgentActivityData, ChatAgentBarData } from "@generated/types/chat";
import RollTransition from "./RollTransition.vue";
import { useActivityQueue } from "../../composables/useActivityQueue";

/**
 * The agent's status in the foot of a chat's message box, in one quiet colour: what the agent does in a word, and after
 * it, always at the same place, the command it runs, each rolling up into place, or what it waits for. Nothing in it takes
 * a click.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        bar: ChatAgentBarData;
        activity?: ChatAgentActivityData[];
    }>(),
    {
        activity: () => [],
    },
);

// ----------[ State ]----------

const queuedKeys = new Set<string>();

// ----------[ Composables ]----------

const queue = useActivityQueue();

// ----------[ Computed ]----------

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

// ----------[ Watchers ]----------

watch(() => props.activity, queueNew, { deep: true });

watch(
    () => props.bar.isWorking,
    (isWorking) => (isWorking ? queue.start() : queue.clear()),
    { immediate: true },
);

// ----------[ Lifecycle ]----------

props.activity.slice(0, -1).forEach((activity) => queuedKeys.add(activity.key));
queueNew(props.activity);

// ----------[ Methods ]----------

function queueNew(activities: ChatAgentActivityData[]): void {
    for (const activity of activities) {
        const isNew = activity.actorId === props.bar.agent?.actorId && !queuedKeys.has(activity.key);

        if (isNew) {
            queuedKeys.add(activity.key);
            queue.push({ key: activity.key, title: activity.title, subject: activity.subject ?? "" });
        }
    }
}
</script>

<template>
    <div class="flex h-6 min-w-0 flex-1 items-center" data-chat-agent-bar>
        <div class="flex min-w-0 flex-1 items-baseline gap-2.5 overflow-hidden" data-running-command>
            <StateBadge
                role="status"
                class="w-16 flex-none"
                :label="state"
                :tone="isOffline ? 'waiting' : 'quiet'"
                :pulses="bar.isWorking"
                data-chat-state
            />
            <RollTransition>
                <template v-if="command">
                    <span
                        :key="command.key"
                        class="min-w-0 truncate font-mono text-[10px] font-semibold text-text-4/80"
                        data-chat-activity-line
                    >
                        <span data-chat-activity-title>{{ command.title }}</span>
                        <span class="ml-1.5 font-normal text-text-4/60" data-chat-activity-subject>
                            {{ command.subject }}
                        </span>
                    </span>
                </template>
                <template v-else-if="waitingFor">
                    <span class="min-w-0 truncate text-small text-text-4" data-chat-waiting-for>
                        {{ waitingFor }}
                    </span>
                </template>
            </RollTransition>
        </div>
    </div>
</template>
