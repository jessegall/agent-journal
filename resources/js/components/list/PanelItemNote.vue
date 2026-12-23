<script setup lang="ts">
import type { PanelItemData } from "@/generated/types/core";
import type { PanelListSize } from "@shared/usePanelListView";

/**
 * What stands at the right end of an item in a panel: its note, and the quiet line below it, or beside it on a compact
 * item.
 */

// ----------[ Setup ]----------

defineProps<{
    item: PanelItemData;
    size: PanelListSize;
    selected?: boolean;
}>();
</script>

<template>
    <span
        class="flex min-w-7 flex-none text-right tabular-nums"
        :class="[
            size === 'large' ? 'text-small' : 'text-meta',
            size === 'compact' ? 'flex-row-reverse gap-2' : 'flex-col',
            selected ? 'text-text-3' : 'text-text-4',
        ]"
    >
        <span data-panel-item-note>{{ item.note }}</span>
        <template v-if="item.noteLine">
            <span data-panel-item-note-line>{{ item.noteLine }}</span>
        </template>
    </span>
</template>
