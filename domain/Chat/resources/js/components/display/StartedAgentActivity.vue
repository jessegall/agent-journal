<script setup lang="ts">
import StartedAgentActivityLine from "@domain/chat/components/list/StartedAgentActivityLine.vue";
import type { StartedAgentActivityData } from "@generated/types/chat";

/**
 * What a child did, the newest first, one line each.
 */

// ----------[ Setup ]----------

defineProps<{
    activity: StartedAgentActivityData[];
}>();
</script>

<template>
    <ol data-started-agent-activity>
        <template v-for="line in activity" :key="line.key">
            <StartedAgentActivityLine :line="line" />
        </template>
    </ol>
</template>
