<script setup lang="ts">
import { computed } from "vue";

/**
 * The bar at the top of a panel or a card: its icon in a tile, sized by the bar, with its status on the tile's corner,
 * its title and a line under it, and what stands at its start and end. A panel's bar is roomier than a card's; a bar with nothing under it draws no line.
 */
const props = withDefaults(defineProps<{ title: string; subline?: string; density?: "panel" | "card" }>(), {
    subline: undefined,
    density: "panel",
});

const STYLES = {
    panel: { bar: "gap-3 px-4 py-3", tile: "size-8", icon: "lg", title: "", subline: "text-small" },
    card: {
        bar: "gap-2 py-1.5 pr-1.5 pl-2.5",
        tile: "size-5.5",
        icon: "sm",
        title: "text-body",
        subline: "text-badge",
    },
} as const;

const look = computed(() => STYLES[props.density]);
</script>

<template>
    <header class="flex items-center border-b border-border last:border-b-0" :class="look.bar" data-header-bar>
        <slot name="start" />
        <span
            class="relative flex shrink-0 items-center justify-center rounded-control bg-chip text-text-2"
            :class="look.tile"
            data-header-bar-icon
        >
            <slot name="icon" :size="look.icon" />
            <slot name="status" />
        </span>
        <div class="min-w-0 flex-1" tabindex="-1">
            <div class="flex min-w-0 items-center">
                <b class="block truncate font-medium text-text" :class="look.title">{{ title }}</b>
                <slot name="title-end" />
            </div>
            <template v-if="subline">
                <small class="block truncate text-text-3" :class="look.subline" data-header-bar-subline>{{
                    subline
                }}</small>
            </template>
        </div>
        <slot name="end" />
    </header>
</template>
