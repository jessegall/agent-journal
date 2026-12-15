<script setup lang="ts">
import { computed } from "vue";
import ListPageLayout from "@layouts/ListPageLayout.vue";
import ListPageItems from "@components/layout/ListPageItems.vue";
import GalleryItem from "@components/list/GalleryItem.vue";
import ListPager from "@components/list/ListPager.vue";
import TileGrid from "@components/list/TileGrid.vue";
import TileViewSwitch from "@components/list/TileViewSwitch.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type { GalleryTileData, ListFiltersData, ListFrameData, ListResultsData } from "@/generated/types/core";
import { useStoredChoice } from "@shared/useStoredChoice";

/**
 * A gallery page, drawn from the layout its page object sends: the list page's frame with its items as a grid of
 * tiles, or as rows that lead with an image's own picture while the viewer chooses the list, and the record a tile
 * opens beside the grid, which is given the way back to the grid as `close`.
 */

// ----------[ Types ]----------

type GalleryResults = ListResultsData & { items: GalleryTileData[] };

// ----------[ Setup ]----------

const props = defineProps<{
    results: GalleryResults;
    frame: ListFrameData;
    filters: ListFiltersData;
    selectedKey: string | null;
    pageProps?: Record<string, unknown>;
}>();

defineOptions({
    inheritAttrs: false,
});

const VIEWS = ["grid", "list"] as const;
const PAGING_ONLY = ["results"];

// ----------[ Composables ]----------

const view = useStoredChoice("gallery-view", VIEWS);

// ----------[ Computed ]----------

const pager = computed(() => props.results.pager);
</script>

<template>
    <ListPageLayout
        :results="results"
        :frame="frame"
        :filters="filters"
        :selected-key="selectedKey"
        :page-props="pageProps"
        v-bind="$attrs"
        data-gallery-page
    >
        <template #header-actions>
            <TileViewSwitch v-model="view" />
        </template>
        <template #items>
            <SwitchCase :value="view">
                <template #grid>
                    <TileGrid :tiles="results.items" :selected-key="selectedKey" />
                    <template v-if="pager.lastPage > 1">
                        <ListPager v-bind="pager" :only="PAGING_ONLY" />
                    </template>
                </template>
                <template #list>
                    <ListPageItems
                        :frame="frame"
                        :results="results"
                        :selected-key="selectedKey"
                        :list-href="filters.listHref"
                        :row-component="GalleryItem"
                    />
                </template>
            </SwitchCase>
        </template>
    </ListPageLayout>
</template>
