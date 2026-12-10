<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type { ListFiltersData, ListFrameData, ListResultsData } from "@shared/CoreTypes";

/**
 * Every Plans page: the plans, and beside them what the page names for its slot, such as one plan at one of its tabs,
 * one of its phases or one of its tasks.
 */
defineOptions({ inheritAttrs: false });
defineProps<{ results: ListResultsData; frame: ListFrameData; filters: ListFiltersData; selectedKey: string | null }>();
</script>

<template>
    <ListPageLayout
        :results="results"
        :frame="frame"
        :filters="filters"
        :selected-key="selectedKey"
        :is-reader-shown="frame.slotComponent !== undefined"
        :page-props="{ ...$attrs }"
        data-plans
    />
</template>
