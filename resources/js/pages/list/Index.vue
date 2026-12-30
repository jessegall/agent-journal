<script setup lang="ts">
import ListPageLayout from "@layouts/ListPageLayout.vue";
import type {
    ListDetailData,
    ListFiltersData,
    ListFrameData,
    ListLandingData,
    ListResultsData,
    PageActionData,
    WayData,
} from "@/generated/types/core";

/**
 * Every list page: the layout its page object sends, and the page's own props for the components it names.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    results: ListResultsData;
    frame: ListFrameData;
    filters: ListFiltersData;
    selectedKey: string | null;
    detail?: ListDetailData | null;
    pendingAction?: PageActionData | null;
    landing?: ListLandingData | null;
    landingCards: WayData[];
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <ListPageLayout v-bind="props" :page-props="{ ...$attrs }" />
</template>
