<script setup lang="ts">
import SubagentActivityLine from "../list/SubagentActivityLine.vue";
import type { SubagentActivityData } from "@generated/types/chat";

/**
 * What a subagent did, the newest first, one line each.
 */

// ----------[ Setup ]----------

defineProps<{
    activity: SubagentActivityData[];
}>();
</script>

<template>
    <ol data-subagent-activity>
        <template v-for="line in activity" :key="line.key">
            <SubagentActivityLine :line="line" />
        </template>
    </ol>
</template>
