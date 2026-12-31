<script setup lang="ts">
import { computed, watch } from "vue";
import type { ChatAgentActivityData, ChatAgentBarData, ChatAgentTurnData } from "@generated/types/chat";
import AgentStatusLine from "./AgentStatusLine.vue";
import { useActivityQueue } from "../../composables/useActivityQueue";
import { useLiveConnection } from "@/composables/useLiveConnection";
import { translate } from "@shared/translate";

/**
 * The agent's status in the foot of a chat's message box, in one quiet colour: what the agent does in a word, and after
 * it, always at the same place, the command it runs, of which only what changes rolls up into place, what its start is
 * at once that takes over a second, or what it waits for. The word goes while the chat shows the start itself, and its
 * room stays. Nothing in it takes a click.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        bar: ChatAgentBarData;
        turn: ChatAgentTurnData;
        activity?: ChatAgentActivityData[];
        isStartInSight?: boolean;
    }>(),
    {
        activity: () => [],
        isStartInSight: false,
    },
);

const RECONNECTING = translate("chat.frontend.display.agent_bar.reconnecting");

// ----------[ State ]----------

const queuedKeys = new Set<string>();

// ----------[ Composables ]----------

const queue = useActivityQueue();
const { isLost } = useLiveConnection();

// ----------[ Computed ]----------

const isStopping = computed(() => props.turn.isWorking && props.turn.stop?.isRequested === true);
const waitingFor = computed(() => (props.turn.isWorking ? null : props.bar.waitingFor));
const isThinking = computed(() => props.turn.isThinking && queue.isStill.value);
const isOffline = computed(() => !props.turn.isWorking && waitingFor.value === null && props.bar.isOffline);

const state = computed(() => {
    if (isLost.value) return RECONNECTING;
    if (isStopping.value) return props.bar.stoppingLabel;
    if (props.turn.isWorking) return isThinking.value ? props.bar.thinkingLabel : props.bar.workingLabel;

    return waitingFor.value === null ? props.bar.restingLabel : props.bar.waitingLabel;
});

const isStartShown = computed(() => props.isStartInSight && props.bar.isStarting && !isLost.value);
const startLine = computed(() => (isStartShown.value ? null : props.bar.startLine));
const isCommandShown = computed(() => !isLost.value && props.turn.isWorking && !isStopping.value && !isThinking.value);
const command = computed(() => (isCommandShown.value ? queue.shown.value : null));

// ----------[ Watchers ]----------

watch(() => props.activity, queueNew, { deep: true });

watch(
    () => props.turn.isWorking,
    (isWorking) => (isWorking ? queue.start() : queue.clear()),
    { immediate: true },
);

// ----------[ Lifecycle ]----------

activityBefore().forEach((activity) => queuedKeys.add(activity.key));
queueNew(props.activity);

// ----------[ Methods ]----------

function activityBefore(): ChatAgentActivityData[] {
    return props.turn.isWorking ? props.activity.slice(0, -1) : props.activity;
}

function queueNew(activities: ChatAgentActivityData[]): void {
    for (const activity of activities) {
        const isNew = activity.actorId === props.bar.agentActorId && !queuedKeys.has(activity.key);

        if (isNew) {
            queuedKeys.add(activity.key);
            queue.push({ key: activity.key, title: activity.title, subject: activity.subject ?? "" });
        }
    }
}
</script>

<template>
    <div
        class="flex h-6 min-w-0 flex-1 items-center"
        :data-waits-for="bar.startWait?.reason"
        :data-wait-next="bar.startWait?.next"
        data-chat-agent-bar
    >
        <AgentStatusLine
            :label="state"
            :tone="isOffline || isLost ? 'waiting' : 'quiet'"
            :pulses="turn.isWorking"
            :badge="isLost ? 'wide' : 'steady'"
            :hides-badge="isStartShown"
            :command="command"
            :note="startLine ?? waitingFor"
            :is-starting="Boolean(startLine)"
            data-running-command
        />
    </div>
</template>

<style>
/* A quick start is over before it is told what it is at. */
.chat-start-line {
    animation: chat-start-line 180ms 1s both;
}

@keyframes chat-start-line {
    from {
        opacity: 0;
    }
}
</style>
