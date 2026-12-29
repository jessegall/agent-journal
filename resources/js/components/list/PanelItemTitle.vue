<script setup lang="ts">
import PanelItemFocusDot from "@components/list/PanelItemFocusDot.vue";
import type { PanelItemData } from "@/generated/types/core";
import { useShownPaths } from "@shared/shownPath";

/**
 * The title of an item in a panel, behind its number and cut off where the line is too short, and its status in words
 * for who cannot see it.
 */

// ----------[ Setup ]----------

defineProps<{
    item: PanelItemData;
    isMedium: boolean;
}>();

// ----------[ Composables ]----------

const { shown } = useShownPaths();
</script>

<template>
    <span class="flex items-baseline gap-1.5">
        <template v-if="item.focus"><PanelItemFocusDot :focus="item.focus" /></template>
        <template v-if="item.number !== null">
            <span class="flex-none text-text-4 tabular-nums" data-panel-item-number>#{{ item.number }}</span>
        </template>
        <span class="truncate" :class="{ 'font-medium': isMedium }">{{ shown(item.label) }}</span>
        <template v-if="item.iconStatusLabel">
            <span class="sr-only">{{ item.iconStatusLabel }}</span>
        </template>
    </span>
</template>
