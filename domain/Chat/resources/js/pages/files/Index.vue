<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import ListPageItems from "@components/layout/ListPageItems.vue";
import FileItem from "../../components/list/FileItem.vue";
import FileItems from "../../components/list/FileItems.vue";
import TileGrid from "../../components/list/TileGrid.vue";
import TileViewSwitch from "../../components/list/TileViewSwitch.vue";
import type { ListDetailData, ListFiltersData, ListFrameData, ListResultsData } from "@generated/types/core";
import type { FileTileData } from "@generated/types/chat";
import { useStoredChoice } from "@shared/useStoredChoice";

/**
 * The files given in the chats: the list page with its items as a grid of tiles, or as rows that lead with an image's own
 * picture while the viewer chooses the list, and the file a tile opens beside the grid.
 */

// ----------[ Types ]----------

type FileResults = ListResultsData & { items: FileTileData[] };

// ----------[ Setup ]----------

const props = defineProps<{
    results: FileResults;
    frame: ListFrameData;
    filters: ListFiltersData;
    selectedKey: string | null;
    detail?: ListDetailData | null;
}>();

defineOptions({
    inheritAttrs: false,
});

const VIEWS = ["grid", "list"] as const;

// ----------[ Composables ]----------

const view = useStoredChoice("files-view", VIEWS);
</script>

<template>
    <ListPageLayout v-bind="props" :page-props="{ ...$attrs }" data-files-page>
        <template #header-actions>
            <TileViewSwitch v-model="view" />
        </template>
        <template #items>
            <FileItems :pager="results.pager" :view="view">
                <template #tiles>
                    <TileGrid :tiles="results.items" :selected-key="selectedKey" :sections="results.sections" />
                </template>
                <template #items>
                    <ListPageItems
                        :frame="frame"
                        :results="results"
                        :selected-key="selectedKey"
                        :list-href="filters.listHref"
                        :row-component="FileItem"
                    />
                </template>
            </FileItems>
        </template>
    </ListPageLayout>
</template>
