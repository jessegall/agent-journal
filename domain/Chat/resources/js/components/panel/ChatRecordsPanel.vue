<script setup lang="ts">
import { computed } from "vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import LoadedList from "@components/list/LoadedList.vue";
import PanelList from "@components/list/PanelList.vue";
import { shownItemsOf } from "@shared/usePanelListPages";
import type { ChatPanelData } from "@generated/types/chat";
import type { PanelItemData, PanelListData } from "@generated/types/core";

/**
 * The panel beside a chat that lists the records of one domain it used in the groups of their status, each opening in
 * the panel, with a line above them once every one has ended.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    panel: Pick<ChatPanelData, "emptyNotice" | "endedNotice">;
    items: PanelListData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Computed ]----------

const shownItems = computed(() => shownItemsOf(props.items));

// ----------[ Methods ]----------

function hasAllEnded(items: PanelItemData[]): boolean {
    return items.every((item) => item.group?.isFolded === true);
}
</script>

<template>
    <LoadedList v-slot="{ items: loaded }" :items="shownItems" :empty="panel.emptyNotice">
        <template v-if="panel.endedNotice && hasAllEnded(loaded)">
            <EmptyState
                density="panel"
                :icon="panel.endedNotice.icon"
                :title="panel.endedNotice.title"
                :text="panel.endedNotice.text"
            />
        </template>
        <PanelList :items="loaded" :older-counts="items.olderCounts" />
    </LoadedList>
</template>
