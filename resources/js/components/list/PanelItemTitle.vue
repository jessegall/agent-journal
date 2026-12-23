<script setup lang="ts">
import type { PanelItemData } from "@/generated/types/core";
import { useShownPaths } from "@shared/shownPath";

/**
 * The title of an item in a panel, behind its number and, on a compact item, in front of its quiet words, each cut off by itself where the
 * line is too short, and its status in words for who cannot see it.
 */

// ----------[ Setup ]----------

defineProps<{
    item: PanelItemData;
    isMedium: boolean;
    hasAside: boolean;
}>();

// ----------[ Composables ]----------

const { shown } = useShownPaths();
</script>

<template>
    <span class="flex items-baseline gap-1.5">
        <template v-if="item.number !== null">
            <span class="flex-none text-text-4 tabular-nums" data-panel-item-number>#{{ item.number }}</span>
        </template>
        <span class="truncate" :class="{ 'font-medium': isMedium, 'max-w-[62%] flex-none': hasAside }">
            {{ shown(item.label) }}
        </span>
        <template v-if="hasAside">
            <span class="min-w-0 truncate text-small text-text-3" data-panel-item-aside>{{ item.aside }}</span>
        </template>
        <template v-if="item.iconStatusLabel">
            <span class="sr-only">{{ item.iconStatusLabel }}</span>
        </template>
    </span>
</template>
