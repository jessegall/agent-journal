<script setup lang="ts">
import SubagentReader from "../reader/SubagentReader.vue";
import type { ChatEntryData, ChatSubagentData } from "@generated/types/chat";
import type { ChildScreenTabData } from "@generated/types/core";

/**
 * The panel beside a chat that shows one subagent of it as it works.
 */

// ----------[ Setup ]----------

defineProps<{
    subagent?: ChatSubagentData;
    subagentTabs: ChildScreenTabData[];
    subagentTab: string;
    subagentMessages?: ChatEntryData[];
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <template v-if="subagent">
        <SubagentReader
            :key="subagent.key"
            :subagent="subagent"
            :tabs="subagentTabs"
            :active-tab="subagentTab"
            :messages="subagentMessages"
        />
    </template>
</template>
