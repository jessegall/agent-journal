<script setup lang="ts">
import { computed } from "vue";
import { useStartedAgentRows } from "@domain/chat/composables/useStartedAgentRows";
import { useStartedAgentSteps } from "@domain/chat/composables/useStartedAgentSteps";
import ReaderSettingSelect from "@components/reader/ReaderSettingSelect.vue";
import ChatRecordsPanel from "./ChatRecordsPanel.vue";
import type { ChatPanelData } from "@generated/types/chat";
import type { PanelListData, ReaderSettingData } from "@generated/types/core";

/**
 * What the card over a chat lists: the agents started in it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    panel: ChatPanelData;
    items: PanelListData;
    startSwitch: ReaderSettingData | null;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Composables ]----------

const list = useStartedAgentRows(() => props.items, "cardContents.subagents.items");
const shownItems = useStartedAgentSteps(() => list.value.items);

// ----------[ Computed ]----------

const shownList = computed(() => ({ ...list.value, items: shownItems.value }));
</script>

<template>
    <template v-if="startSwitch">
        <div class="border-b border-line px-1 py-1" data-start-switch>
            <ReaderSettingSelect :setting="startSwitch" />
        </div>
    </template>
    <ChatRecordsPanel :panel="panel" :items="shownList" />
</template>
