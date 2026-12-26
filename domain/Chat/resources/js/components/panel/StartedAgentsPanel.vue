<script setup lang="ts">
import { computed } from "vue";
import { useStartedAgentSteps } from "@domain/chat/composables/useStartedAgentSteps";
import ChatRecordsPanel from "./ChatRecordsPanel.vue";
import type { ChatPanelData } from "@generated/types/chat";
import type { PanelListData } from "@generated/types/core";

/**
 * What the card over a chat lists: the agents started in it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    panel: ChatPanelData;
    items: PanelListData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Composables ]----------

const shownItems = useStartedAgentSteps(() => props.items.items);

// ----------[ Computed ]----------

const shownList = computed(() => ({ ...props.items, items: shownItems.value }));
</script>

<template>
    <ChatRecordsPanel :panel="panel" :items="shownList" />
</template>
