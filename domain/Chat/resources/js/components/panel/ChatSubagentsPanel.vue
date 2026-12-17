<script setup lang="ts">
import ListPager from "@components/list/ListPager.vue";
import ChatRecordsPanel from "./ChatRecordsPanel.vue";
import type { ChatPanelData, ChatSubagentsData } from "@generated/types/chat";

/**
 * The panel beside a chat that lists the agents started in it, a page at a time.
 */

// ----------[ Setup ]----------

defineProps<{
    panel: ChatPanelData;
    items?: ChatSubagentsData;
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <ChatRecordsPanel :panel="panel" :items="items?.agents" />
    <template v-if="items">
        <ListPager v-bind="items.pager" :only="['items']" preserve-state />
    </template>
</template>
