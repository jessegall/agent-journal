<script setup lang="ts">
import { computed } from "vue";
import ListPager from "@components/list/ListPager.vue";
import { usePanelListPlace } from "@shared/panelListPlace";
import { useSubagentSteps } from "../../composables/useSubagentSteps";
import ChatRecordsPanel from "./ChatRecordsPanel.vue";
import type { ChatPanelData } from "@generated/types/chat";
import type { PanelListData } from "@generated/types/core";

/**
 * What the card over a chat lists: the agents started in it, a page at a time.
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

const PLACE = usePanelListPlace();
const shownItems = useSubagentSteps(() => props.items.items);

// ----------[ Computed ]----------

const shownList = computed(() => ({ ...props.items, items: shownItems.value }));
</script>

<template>
    <ChatRecordsPanel :panel="panel" :items="shownList" />
    <template v-if="items.pager">
        <ListPager v-bind="items.pager" :only="[PLACE.valueName('items')]" preserve-state />
    </template>
</template>
