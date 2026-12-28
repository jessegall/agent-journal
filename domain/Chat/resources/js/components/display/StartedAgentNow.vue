<script setup lang="ts">
import { computed, ref, watch } from "vue";
import type { StartedAgentNowData } from "@generated/types/chat";
import { useActivityQueue } from "../../composables/useActivityQueue";
import AgentStatusLine from "./AgentStatusLine.vue";

/**
 * The child's last message and live status at the top of its reader, worded and drawn as the agent's own status: a command
 * stays in sight for a least time, and the child thinks again only once nothing new came for a while.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    now: StartedAgentNowData;
}>();

// ----------[ State ]----------

const workingLabel = ref("");

// ----------[ Composables ]----------

const queue = useActivityQueue();

// ----------[ Computed ]----------

const isRunning = computed(() => props.now.status === "running");
const shown = computed(() => (isRunning.value && !queue.isStill.value ? queue.shown.value : null));
const current = computed(() => (isRunning.value && props.now.line ? { title: props.now.line, subject: "" } : null));
const command = computed(() => shown.value ?? current.value);
const label = computed(() => (command.value === null ? props.now.label : workingLabel.value));
const runningSince = computed(() => (command.value?.title === props.now.line ? props.now.runningSince : null));

// ----------[ Watchers ]----------

watch(() => props.now, queueNew, { immediate: true });

// ----------[ Methods ]----------

function queueNew(now: StartedAgentNowData, before?: StartedAgentNowData): void {
    if (now.status !== "running") {
        queue.clear();

        return;
    }

    if (now.line === null) return;

    workingLabel.value = now.label;

    const isSame = now.line === before?.line && now.runningSince === before.runningSince;

    if (!isSame) queue.push({ key: `${now.runningSince} ${now.line}`, title: now.line, subject: "" });
}
</script>

<template>
    <section
        class="mx-6 mt-3 min-w-0 rounded-card border border-line bg-bg-2 px-3 py-2.25 text-field"
        data-started-agent-now
        :data-status="now.status"
    >
        <template v-if="now.text">
            <p class="mb-0.75 line-clamp-3 [overflow-wrap:anywhere] text-text" v-text="now.text" />
        </template>
        <AgentStatusLine
            :label="label"
            :command="command"
            :note="now.line"
            :tone="now.status === 'waiting' ? 'waiting' : 'quiet'"
            :pulses="isRunning"
            :running-since="runningSince"
        />
    </section>
</template>
