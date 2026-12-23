<script setup lang="ts">
import { hasEnded } from "@components/list/hasEnded";
import PanelItemNote from "@components/list/PanelItemNote.vue";
import PanelItemStep from "@components/list/PanelItemStep.vue";
import type { PanelItemData } from "@/generated/types/core";
import { useShownPaths } from "@shared/shownPath";

/**
 * The words of a compact item with a mark on one line: its title, its quiet words, what happens now and its note. Its
 * quiet line is left out.
 */

// ----------[ Setup ]----------

defineProps<{
    item: PanelItemData;
    hasLine: boolean;
    selected?: boolean;
}>();

// ----------[ Composables ]----------

const { shown } = useShownPaths();
</script>

<template>
    <span
        class="flex min-w-0 flex-1 items-baseline gap-2 text-meta tabular-nums"
        :class="selected ? 'text-text-3' : 'text-text-4'"
    >
        <span
            class="max-w-[62%] flex-none truncate text-field font-medium"
            :class="hasEnded(item) ? 'text-text-3' : 'text-text'"
        >
            {{ shown(item.label) }}
        </span>
        <template v-if="item.iconStatusLabel">
            <span class="sr-only">{{ item.iconStatusLabel }}</span>
        </template>
        <span class="min-w-0 flex-1 truncate text-small text-text-3" data-panel-item-aside>{{ item.aside }}</span>
        <template v-if="hasLine"><PanelItemStep :item="item" /></template>
        <PanelItemNote class="min-w-9" :item="item" size="compact" :selected="selected" />
    </span>
</template>
