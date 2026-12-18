<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import type { ListPageItemData } from "@/generated/types/core";

/**
 * One tile of a grid: a picture in its slot, the item's label and the line under it, opening the item's address. The
 * selected tile is marked, and the dots of its menu show on hover and focus.
 */

// ----------[ Setup ]----------

defineProps<{
    item: ListPageItemData;
    selected: boolean;
}>();
</script>

<template>
    <div class="group/tile relative min-w-0">
        <Link
            :href="item.href ?? undefined"
            preserve-scroll
            preserve-state
            :aria-current="selected ? 'true' : undefined"
            :data-tile="item.key"
            :data-context-menu="item.contextMenu ?? undefined"
            class="block rounded-card border p-2 outline-none focus-visible:ring-2 focus-visible:ring-focus"
            :class="selected ? 'border-border-2 bg-sel' : 'border-transparent hover:bg-hover'"
        >
            <div class="h-26 overflow-hidden rounded-md border border-line bg-bg-2" aria-hidden="true">
                <slot />
            </div>
            <p class="mt-2 truncate text-small font-medium text-text" data-tile-label>{{ item.label }}</p>
            <template v-if="item.line">
                <p class="truncate text-badge text-text-3" data-tile-line>{{ item.line }}</p>
            </template>
        </Link>
        <template v-if="item.contextMenu">
            <span
                class="absolute top-3 right-3 hidden group-focus-within/tile:inline-flex group-hover/tile:inline-flex pointer-coarse:inline-flex"
            >
                <ItemMenuButton :mark="item.contextMenu" :subject="item.label" />
            </span>
        </template>
    </div>
</template>
