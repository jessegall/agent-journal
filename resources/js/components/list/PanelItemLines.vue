<script setup lang="ts">
import { hasEnded } from "@components/list/hasEnded";
import PanelItemLine from "@components/list/PanelItemLine.vue";
import PanelItemNote from "@components/list/PanelItemNote.vue";
import PanelItemStep from "@components/list/PanelItemStep.vue";
import type { PanelItemData } from "@/generated/types/core";
import { useShownPaths } from "@shared/shownPath";

/**
 * The words of an item with a mark, each line quieter than the one above it: its title, its quiet words and its quiet
 * line, with at the end its note and below that what happens now. An item without quiet words has a line less.
 */

// ----------[ Setup ]----------

defineProps<{
    item: PanelItemData;
    size: "normal" | "large";
    hasLine: boolean;
    selected?: boolean;
}>();

const TITLES = { normal: "text-body leading-4.5", large: "text-empty leading-5" };
const ASIDES = { normal: "text-small leading-4.25", large: "text-body leading-4.5" };
const QUIET_LINES = { normal: "text-meta leading-3.75", large: "text-small leading-4" };
const NOTES = { normal: "ml-auto leading-3.75", large: "ml-auto leading-4" };

// ----------[ Composables ]----------

const { shown } = useShownPaths();
</script>

<template>
    <span class="flex min-w-0 flex-1 flex-col" :class="selected ? 'text-text-3' : 'text-text-4'">
        <PanelItemLine>
            <span
                class="min-w-0 truncate font-medium"
                :class="[TITLES[size], hasEnded(item) ? 'text-text-3' : 'text-text']"
            >
                {{ shown(item.label) }}
            </span>
            <template v-if="item.iconStatusLabel">
                <span class="sr-only">{{ item.iconStatusLabel }}</span>
            </template>
            <PanelItemNote :class="NOTES[size]" :item="item" :size="size" :selected="selected" />
        </PanelItemLine>
        <template v-if="item.aside">
            <PanelItemLine>
                <span class="min-w-0 truncate text-text-3" :class="ASIDES[size]" data-panel-item-aside>
                    {{ item.aside }}
                </span>
                <template v-if="hasLine"><PanelItemStep :class="QUIET_LINES[size]" :item="item" /></template>
            </PanelItemLine>
        </template>
        <PanelItemLine class="mt-0.5" :class="QUIET_LINES[size]">
            <span class="min-w-0 truncate" data-panel-item-note-line>{{ item.noteLine }}</span>
            <template v-if="hasLine && !item.aside"><PanelItemStep :item="item" /></template>
        </PanelItemLine>
    </span>
</template>
