<script setup lang="ts">
import GalleryPageLayout from "@layouts/GalleryPageLayout.vue";
import type { GalleryTileData, ListFiltersData, ListFrameData, ListResultsData } from "@/generated/types/core";

/**
 * Every gallery page: the layout its page object sends, and the page's own props for the components it names.
 */

// ----------[ Setup ]----------

defineProps<{
    results: ListResultsData & { items: GalleryTileData[] };
    frame: ListFrameData;
    filters: ListFiltersData;
    selectedKey: string | null;
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <GalleryPageLayout
        :results="results"
        :frame="frame"
        :filters="filters"
        :selected-key="selectedKey"
        :page-props="{ ...$attrs }"
    />
</template>
