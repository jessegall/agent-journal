<script setup lang="ts">
import { computed } from "vue";
import type { StartedAgentNowData } from "@generated/types/chat";
import AgentStatusLine from "./AgentStatusLine.vue";

/**
 * The child's last message and live status at the top of its reader, worded and drawn as the agent's own status.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    now: StartedAgentNowData;
}>();

// ----------[ Computed ]----------

const isRunning = computed(() => props.now.status === "running");

const command = computed(() => (isRunning.value && props.now.line ? { title: props.now.line, subject: "" } : null));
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
            :label="now.label"
            :command="command"
            :note="now.line"
            :tone="now.status === 'waiting' ? 'waiting' : 'quiet'"
            :pulses="isRunning"
            :running-since="now.runningSince"
        />
    </section>
</template>
