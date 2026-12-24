<script setup lang="ts">
import SubagentReader from "../reader/SubagentReader.vue";
import type {
    ChatEditedFileData,
    ChatSubagentData,
    ChatTerminalLineData,
    SubagentActivityData,
    SubagentMessageEntryData,
    SubagentOverviewData,
} from "@generated/types/chat";
import type { ChildScreenTabData } from "@generated/types/core";

/**
 * The panel beside a chat that shows one subagent of it as it works, with the data of the tab that is open.
 */

// ----------[ Setup ]----------

defineProps<{
    subagent?: ChatSubagentData;
    subagentTabs: ChildScreenTabData[];
    subagentTab: string;
    subagentOverview?: SubagentOverviewData;
    subagentMessages?: SubagentMessageEntryData[];
    subagentActivity?: SubagentActivityData[];
    subagentFiles?: ChatEditedFileData[];
    subagentCommands?: ChatTerminalLineData[];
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
            :overview="subagentOverview"
            :messages="subagentMessages"
            :activity="subagentActivity"
            :files="subagentFiles"
            :commands="subagentCommands"
        />
    </template>
</template>
