<script setup lang="ts">
import ListPager from "@components/list/ListPager.vue";
import ChatRecordsPanel from "./ChatRecordsPanel.vue";
import type { ChatPanelData } from "@generated/types/chat";
import type { PanelListData } from "@generated/types/core";

/**
 * The panel beside a chat that lists the agents started in it, a page at a time.
 */

// ----------[ Setup ]----------

defineProps<{
    panel: ChatPanelData;
    items?: PanelListData;
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <ChatRecordsPanel :panel="panel" :items="items" />
    <template v-if="items?.pager">
        <ListPager v-bind="items.pager" :only="['items']" preserve-state />
    </template>
</template>
