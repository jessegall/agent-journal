<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, nextTick, useTemplateRef } from "vue";
import ListGroup from "@components/list/ListGroup.vue";
import { itemsBySection } from "@shared/listSections";
import FileThumbnail from "../display/FileThumbnail.vue";
import Tile from "./Tile.vue";
import type { FileTileData } from "@generated/types/chat";
import type { ListSectionData } from "@generated/types/core";

/**
 * A grid of tiles, as many to a row as fit, with the selected one marked. The arrow keys open the next or the previous
 * tile and move the focus to it. Each section the page names has its heading above a grid of its own, and the keys go on
 * from one grid to the next.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    tiles: FileTileData[];
    selectedKey: string | null;
    sections: ListSectionData[];
}>();

const NEXT_KEYS = ["ArrowRight", "ArrowDown"];
const PREVIOUS_KEYS = ["ArrowLeft", "ArrowUp"];

// ----------[ State ]----------

const grids = useTemplateRef<HTMLElement[]>("grids");

// ----------[ Computed ]----------

const sectionTiles = computed(() => itemsBySection(props.tiles, props.sections));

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
    tileElementOf(next.key)?.focus();
}

function tileElementOf(key: string): HTMLElement | null | undefined {
    const selector = `[data-tile="${key}"]`;

    return grids.value?.find((grid) => grid.querySelector(selector))?.querySelector<HTMLElement>(selector);
}
</script>

<template>
    <template v-for="(section, index) in sectionTiles" :key="section.key">
        <template v-if="section.heading">
            <ListGroup
                variant="page"
                :label="section.heading.label"
                :count="section.heading.total"
                :has-line="index > 0"
                :class="{ 'mt-[7px]': index > 0 }"
            />
        </template>
        <ul
            ref="grids"
            role="list"
            class="grid grid-cols-[repeat(auto-fill,minmax(10rem,1fr))] content-start gap-3 p-4"
            :class="{ 'pt-2 pb-3': section.heading }"
            data-tile-grid
            @keydown="move"
        >
            <template v-for="tile in section.items" :key="tile.key">
                <li class="min-w-0">
                    <Tile :item="tile" :selected="tile.key === selectedKey">
                        <FileThumbnail :preview="tile.thumbnail" />
                    </Tile>
                </li>
            </template>
        </ul>
    </template>
</template>
