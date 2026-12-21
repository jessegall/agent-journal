<script setup lang="ts">
import type { SubagentNowData } from "@generated/types/chat";
import AgentStatusLine from "./AgentStatusLine.vue";

/**
 * The subagent's last message and live status at the top of its reader.
 */

// ----------[ Setup ]----------

defineProps<{
    now: SubagentNowData;
}>();
</script>

<template>
    <section
        class="mx-6 mt-3 min-w-0 rounded-card border border-line bg-bg-2 px-3 py-2.25 text-field"
        data-subagent-now
        :data-status="now.status"
    >
        <template v-if="now.text">
            <p class="mb-0.75 line-clamp-3 [overflow-wrap:anywhere] text-text" v-text="now.text" />
        </template>
        <AgentStatusLine
            :label="now.label"
            :note="now.line"
            :tone="now.status === 'waiting' ? 'waiting' : 'quiet'"
            :pulses="now.status === 'running'"
            :running-since="now.runningSince"
        />
    </section>
</template>
