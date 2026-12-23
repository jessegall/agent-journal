<script setup lang="ts">
import { computed } from "vue";
import type { PanelItemData } from "@/generated/types/core";
import type { PanelListSize } from "@shared/usePanelListView";

/**
 * The note at the right end of an item in a panel, which makes way for the dots of the item's menu.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    item: PanelItemData;
    size: PanelListSize;
    selected?: boolean;
}>();

const UNDER_MENU =
    "group-focus-within/item:opacity-0 group-hover/item:opacity-0 group-has-aria-expanded/item:opacity-0 pointer-coarse:opacity-100!";

// ----------[ Computed ]----------

const whileMenuShows = computed(() => {
    if (!props.item.contextMenu) return undefined;

    return [UNDER_MENU, props.size !== "compact" && "pointer-coarse:mr-8"];
});
</script>

<template>
    <span
        class="min-w-7 flex-none text-right tabular-nums"
        :class="[
            size === 'large' ? 'text-small' : 'text-meta',
            selected ? 'text-text-3' : 'text-text-4',
            whileMenuShows,
        ]"
        data-panel-item-note
    >
        {{ item.note }}
    </span>
</template>
