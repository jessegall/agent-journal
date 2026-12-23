<script setup lang="ts">
import { computed } from "vue";
import type { IconStatus, PanelItemData } from "@/generated/types/core";
import { useShownPaths } from "@shared/shownPath";

/**
 * What an item with a mark does now or how it ended, at the end of a line: in yellow when somebody is needed and in red
 * when it failed. It takes its room from what stands in front of it, up to about a third of the item.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    item: PanelItemData;
}>();

const COLOURS: Partial<Record<IconStatus, string>> = {
    waiting: "font-medium text-tone-warn",
    failed: "font-medium text-danger",
};

// ----------[ Composables ]----------

const { shown } = useShownPaths();

// ----------[ Computed ]----------

const colour = computed(() => (props.item.iconStatus ? COLOURS[props.item.iconStatus] : undefined));
</script>

<template>
    <span class="ml-auto max-w-[36%] flex-none truncate text-right" :class="colour" data-panel-item-line>
        {{ shown(item.line ?? "") }}
    </span>
</template>
