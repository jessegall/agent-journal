<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { nextTick, useTemplateRef } from "vue";
import FileThumbnail from "../display/FileThumbnail.vue";
import Tile from "./Tile.vue";
import type { FileTileData } from "@generated/types/chat";

/**
 * A grid of tiles, as many to a row as fit, with the selected one marked. The arrow keys open the next or the previous
 * tile and move the focus to it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    tiles: FileTileData[];
    selectedKey: string | null;
}>();

const NEXT_KEYS = ["ArrowRight", "ArrowDown"];
const PREVIOUS_KEYS = ["ArrowLeft", "ArrowUp"];

// ----------[ State ]----------

const grid = useTemplateRef<HTMLElement>("grid");

// ----------[ Methods ]----------

function stepOf(key: string): number {
    if (NEXT_KEYS.includes(key)) return 1;

    return PREVIOUS_KEYS.includes(key) ? -1 : 0;
}

function currentKeyOf(event: KeyboardEvent): string | null {
    const tile = (event.target as HTMLElement).closest<HTMLElement>("[data-tile]");

    return tile?.dataset.tile ?? props.selectedKey;
}

async function move(event: KeyboardEvent): Promise<void> {
    const step = stepOf(event.key);
    const currentKey = currentKeyOf(event);
    const current = props.tiles.findIndex((tile) => tile.key === currentKey);
    const next = props.tiles[current + step];

    if (step === 0 || next === undefined || !next.href) return;

    event.preventDefault();
    router.visit(next.href, { preserveScroll: true, preserveState: true });
    await nextTick();
    grid.value?.querySelector<HTMLElement>(`[data-tile="${next.key}"]`)?.focus();
}
</script>

<template>
    <ul
        ref="grid"
        role="list"
        class="grid grid-cols-[repeat(auto-fill,minmax(10rem,1fr))] content-start gap-3 p-4"
        data-tile-grid
        @keydown="move"
    >
        <template v-for="tile in tiles" :key="tile.key">
            <li class="min-w-0">
                <Tile :item="tile" :selected="tile.key === selectedKey">
                    <FileThumbnail :preview="tile.thumbnail" />
                </Tile>
            </li>
        </template>
    </ul>
</template>
