<script setup lang="ts">
import SubagentReader from "../reader/SubagentReader.vue";
import type { ChatLayoutData, ChatSubagentData } from "@generated/types/chat";

/**
 * The panel beside a chat that shows one subagent of it as it works.
 */

// ----------[ Setup ]----------

defineProps<{
    layout: ChatLayoutData;
    subagent?: ChatSubagentData;
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <template v-if="subagent"><SubagentReader :subagent="subagent" :labels="layout" /></template>
</template>
