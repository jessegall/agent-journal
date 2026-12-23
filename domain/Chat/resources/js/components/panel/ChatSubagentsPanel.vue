<script setup lang="ts">
import ListPager from "@components/list/ListPager.vue";
import { usePanelListPlace } from "@shared/panelListPlace";
import ChatRecordsPanel from "./ChatRecordsPanel.vue";
import type { ChatPanelData } from "@generated/types/chat";
import type { PanelListData } from "@generated/types/core";

/**
 * What the card over a chat lists: the agents started in it, a page at a time.
 */

// ----------[ Setup ]----------

defineProps<{
    panel: ChatPanelData;
    items: PanelListData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Composables ]----------

const PLACE = usePanelListPlace();
</script>

<template>
    <ChatRecordsPanel :panel="panel" :items="items" />
    <template v-if="items.pager">
        <ListPager v-bind="items.pager" :only="[PLACE.valueName('items')]" preserve-state />
    </template>
</template>
