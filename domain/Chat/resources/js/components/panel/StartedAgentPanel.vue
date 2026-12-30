<script setup lang="ts">
import StartedAgentReader from "@domain/chat/components/reader/StartedAgentReader.vue";
import type {
    ChatEditedFileData,
    StartedAgentData,
    ChatTerminalLineData,
    StartedAgentNowData,
    StartedAgentActivityData,
    StartedAgentOverviewData,
    TalkMessageData,
} from "@generated/types/chat";
import type { ChildScreenTabData } from "@generated/types/core";

/**
 * The panel beside a chat that shows one child of it as it works, with the data of the tab that is open.
 */

// ----------[ Setup ]----------

defineProps<{
    child?: StartedAgentData;
    childNow?: StartedAgentNowData | null;
    childTabs: ChildScreenTabData[];
    childTab: string;
    childOverview?: StartedAgentOverviewData;
    childMessages?: TalkMessageData[];
    childActivity?: StartedAgentActivityData[];
    childFiles?: ChatEditedFileData[];
    childCommands?: ChatTerminalLineData[];
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <template v-if="child">
        <StartedAgentReader
            :key="child.key"
            :child="child"
            :now="childNow"
            :tabs="childTabs"
            :active-tab="childTab"
            :overview="childOverview"
            :messages="childMessages"
            :activity="childActivity"
            :files="childFiles"
            :commands="childCommands"
        />
    </template>
</template>
