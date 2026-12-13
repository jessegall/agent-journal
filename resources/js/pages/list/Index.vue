<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { ListFiltersData, ListFrameData, ListResultsData } from "@/generated/types/core";

/**
 * Every list page: the layout its page object sends, and the page's own props for the components it names.
 */

// ----------[ Setup ]----------

defineProps<{
    results: ListResultsData;
    frame: ListFrameData;
    filters: ListFiltersData;
    selectedKey: string | null;
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <ListPageLayout
        :results="results"
        :frame="frame"
        :filters="filters"
        :selected-key="selectedKey"
        :page-props="{ ...$attrs }"
    />
</template>
