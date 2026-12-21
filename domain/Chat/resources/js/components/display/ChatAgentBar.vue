<script setup lang="ts">
import { computed, watch } from "vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import type { ChatAgentActivityData, ChatAgentBarData } from "@generated/types/chat";
import RollingCommand from "./RollingCommand.vue";
import RollTransition from "./RollTransition.vue";
import { useActivityQueue } from "../../composables/useActivityQueue";
import { useLiveConnection } from "@/composables/useLiveConnection";
import { translate } from "@shared/translate";

/**
 * The agent's status in the foot of a chat's message box, in one quiet colour: what the agent does in a word, and after
 * it, always at the same place, the command it runs, of which only what changes rolls up into place, or what it waits for. Nothing in it takes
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

const RECONNECTING = translate("chat.frontend.display.agent_bar.reconnecting");

// ----------[ State ]----------

const queuedKeys = new Set<string>();

// ----------[ Composables ]----------

const queue = useActivityQueue();
const { isLost } = useLiveConnection();

// ----------[ Computed ]----------

const isStopping = computed(() => props.bar.isWorking && props.bar.stop?.isRequested === true);
const waitingFor = computed(() => (props.bar.isWorking ? null : props.bar.waitingFor));
const isOffline = computed(() => !props.bar.isWorking && waitingFor.value === null && props.bar.isOffline);

const state = computed(() => {
    if (isLost.value) return RECONNECTING;
    if (isStopping.value) return props.bar.stoppingLabel;
    if (props.bar.isWorking) return queue.isThinking.value ? props.bar.thinkingLabel : props.bar.workingLabel;

    return waitingFor.value === null ? props.bar.restingLabel : props.bar.waitingLabel;
});

const isCommandShown = computed(
    () => !isLost.value && props.bar.isWorking && !isStopping.value && !queue.isThinking.value,
);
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
        <div class="flex min-w-0 flex-1 items-center gap-2.5 overflow-hidden" data-running-command>
            <StateBadge
                role="status"
                class="flex-none"
                :class="isLost ? 'w-28' : 'w-16'"
                :label="state"
                :tone="isOffline || isLost ? 'waiting' : 'quiet'"
                :pulses="bar.isWorking"
                data-chat-state
            />
            <RollTransition>
                <template v-if="command">
                    <RollingCommand
                        :key="command.title"
                        :title="command.title"
                        :subject="command.subject"
                        class="flex-1 font-mono text-meta font-medium text-text-4/80"
                        data-chat-activity-line
                    />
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
